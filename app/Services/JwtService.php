<?php

namespace App\Services;

use App\Models\AuthSession;
use App\Models\RevokedToken;
use App\Models\User;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class JwtService
{
    /**
     * Membuat pasangan access token dan refresh token untuk user sekaligus
     * mencatat sesi/login perangkat di tabel auth_sessions.
     */
    public function issueTokenPair(User $user, ?Request $request = null, bool $remember = false): array
    {
        $request ??= app()->bound('request') ? request() : null;
        $now = time();
        $accessJti = (string) Str::uuid();
        $refreshJti = (string) Str::uuid();
        $sessionId = (string) Str::uuid();
        $accessExp = $now + ((int) config('jwt.ttl') * 60);
        $refreshExp = $now + ((int) config('jwt.refresh_ttl') * 60);
        $userAgent = $request?->userAgent();

        $session = AuthSession::create([
            'id' => $sessionId,
            'user_id' => $user->getKey(),
            'family_id' => $sessionId,
            'access_jti' => $accessJti,
            'refresh_jti' => $refreshJti,
            'ip_address' => $request?->ip(),
            'user_agent' => $userAgent,
            'device_label' => \App\Support\ActivityLogger::deviceLabel($userAgent),
            'remember' => $remember,
            'last_active_at' => now(),
            'expires_at' => now()->addSeconds((int) config('jwt.refresh_ttl') * 60),
        ]);

        $access = $this->encodeToken($user, 'access', $accessJti, $session->id, $accessExp);
        $refresh = $this->encodeToken($user, 'refresh', $refreshJti, $session->id, $refreshExp);

        return [
            'access_token' => $access['token'],
            'refresh_token' => $refresh['token'],
            'token_type' => 'Bearer',
            'expires_in' => $access['expires_in'],
            'expires_at' => $access['expires_at'],
            'session_id' => $session->id,
            'user' => $user,
        ];
    }

    /**
     * Rotasi token pada sesi yang sama. Token lama langsung dimasukkan ke daftar cabut.
     */
    public function rotateSession(AuthSession $session, User $user, ?Request $request = null, ?bool $remember = null): array
    {
        $request ??= app()->bound('request') ? request() : null;

        if (! $session->isActive() || $session->user_id !== $user->getKey()) {
            throw new RuntimeException('Sesi sudah tidak berlaku.');
        }

        $this->blacklistToken((object) [
            'jti' => $session->access_jti,
            'exp' => now()->addMinutes((int) config('jwt.ttl'))->getTimestamp(),
            'sid' => $session->id,
        ], 'rotasi_access');

        $this->blacklistToken((object) [
            'jti' => $session->refresh_jti,
            'exp' => now()->addMinutes((int) config('jwt.refresh_ttl'))->getTimestamp(),
            'sid' => $session->id,
        ], 'rotasi_refresh');

        $now = time();
        $accessJti = (string) Str::uuid();
        $refreshJti = (string) Str::uuid();
        $accessExp = $now + ((int) config('jwt.ttl') * 60);
        $refreshExp = $now + ((int) config('jwt.refresh_ttl') * 60);
        $userAgent = $request?->userAgent();

        $session->update([
            'access_jti' => $accessJti,
            'refresh_jti' => $refreshJti,
            'ip_address' => $request?->ip() ?? $session->ip_address,
            'user_agent' => $userAgent ?? $session->user_agent,
            'device_label' => $userAgent ? \App\Support\ActivityLogger::deviceLabel($userAgent) : $session->device_label,
            'remember' => $remember ?? $session->remember,
            'last_active_at' => now(),
            'expires_at' => now()->addSeconds((int) config('jwt.refresh_ttl') * 60),
        ]);

        $access = $this->encodeToken($user, 'access', $accessJti, $session->id, $accessExp);
        $refresh = $this->encodeToken($user, 'refresh', $refreshJti, $session->id, $refreshExp);

        return [
            'access_token' => $access['token'],
            'refresh_token' => $refresh['token'],
            'token_type' => 'Bearer',
            'expires_in' => $access['expires_in'],
            'expires_at' => $access['expires_at'],
            'session_id' => $session->id,
            'user' => $user,
        ];
    }

    /**
     * Membuat satu token JWT lepas (tanpa sesi) untuk kompatibilitas.
     */
    public function generateToken(User $user, string $type = 'access'): array
    {
        $now = time();
        $ttlMinutes = $type === 'refresh'
            ? (int) config('jwt.refresh_ttl')
            : (int) config('jwt.ttl');
        $expiresAt = $now + ($ttlMinutes * 60);

        $token = $this->encodeToken($user, $type, (string) Str::uuid(), null, $expiresAt);

        return [
            'token' => $token['token'],
            'token_type' => 'Bearer',
            'expires_in' => $ttlMinutes * 60,
            'expires_at' => date(DATE_ATOM, $expiresAt),
        ];
    }

    /**
     * Memverifikasi token, klaim issuer/audience, sesi persisten, status akun,
     * versi autentikasi, serta daftar token yang dicabut.
     *
     * @throws RuntimeException
     */
    public function decodeToken(string $token, string $expectedType = 'access'): object
    {
        JWT::$leeway = (int) config('jwt.leeway');

        try {
            $claims = JWT::decode(
                $token,
                new Key($this->secret(), (string) config('jwt.algo'))
            );
        } catch (Throwable $e) {
            throw new RuntimeException('Token tidak valid atau sudah kedaluwarsa.', 0, $e);
        }

        $issuer = (string) config('jwt.issuer');
        $audience = (string) config('jwt.audience');

        if ($issuer !== '' && ! hash_equals($issuer, (string) ($claims->iss ?? ''))) {
            throw new RuntimeException('Issuer token tidak valid.');
        }

        if ($audience !== '' && ! hash_equals($audience, (string) ($claims->aud ?? ''))) {
            throw new RuntimeException('Audience token tidak valid.');
        }

        if (($claims->type ?? null) !== $expectedType) {
            throw new RuntimeException('Tipe token tidak valid.');
        }

        $jti = (string) ($claims->jti ?? '');
        $sid = $claims->sid ?? null;

        if ($sid && $expectedType === 'refresh') {
            $session = AuthSession::find($sid);

            if ($session && ! hash_equals((string) $session->refresh_jti, $jti)) {
                // Indikasi reuse refresh token: cabut seluruh sesi keluarga ini
                // meskipun token lama sudah masuk daftar blacklist.
                $this->revokeSession($session, 'reuse_refresh_token');

                throw new RuntimeException('Refresh token sudah pernah dipakai.');
            }
        }

        if ($this->isBlacklisted($claims)) {
            throw new RuntimeException('Token sudah tidak berlaku.');
        }

        if ($sid) {
            $session = AuthSession::find($sid);

            if (! $session || ! $session->isActive()) {
                throw new RuntimeException('Sesi sudah tidak berlaku.');
            }

            if ((string) $session->user_id !== (string) ($claims->sub ?? '')) {
                throw new RuntimeException('Sesi tidak sesuai dengan pengguna.');
            }

            if ($expectedType === 'refresh' && ! hash_equals((string) $session->refresh_jti, $jti)) {
                // Indikasi reuse refresh token: cabut seluruh sesi keluarga ini.
                $this->revokeSession($session, 'reuse_refresh_token');

                throw new RuntimeException('Refresh token sudah pernah dipakai.');
            }

            if ($expectedType === 'access' && ! hash_equals((string) $session->access_jti, $jti)) {
                throw new RuntimeException('Access token sudah tidak berlaku.');
            }

            $user = User::find($claims->sub);

            if (! $user) {
                throw new RuntimeException('Pengguna tidak ditemukan.');
            }

            $this->assertUserStillValid($user, $claims);

            return $claims;
        }

        $user = User::find($claims->sub ?? null);

        if (! $user) {
            throw new RuntimeException('Pengguna tidak ditemukan.');
        }

        $this->assertUserStillValid($user, $claims);

        return $claims;
    }

    /**
     * Memasukkan token ke blacklist persisten (tabel revoked_tokens) dan cache.
     */
    public function blacklistToken(object $claims, ?string $reason = null): void
    {
        $jti = $claims->jti ?? null;
        if (! $jti) {
            return;
        }

        $expiresAt = isset($claims->exp) ? \Carbon\Carbon::createFromTimestamp((int) $claims->exp) : null;

        try {
            RevokedToken::updateOrCreate(
                ['jti' => (string) $jti],
                ['expires_at' => $expiresAt, 'reason' => $reason]
            );
        } catch (Throwable) {
            // Cache tetap dipakai bila tabel belum tersedia.
        }

        $ttl = max(1, (int) ($claims->exp ?? time()) - time());
        Cache::put($this->blacklistKey((string) $jti), true, $ttl);
    }

    public function isBlacklisted(object $claims): bool
    {
        $jti = $claims->jti ?? null;
        if (! $jti) {
            return false;
        }

        if (Cache::has($this->blacklistKey((string) $jti))) {
            return true;
        }

        try {
            $revoked = RevokedToken::whereKey((string) $jti)
                ->where(function ($query) {
                    $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
                })
                ->exists();

            if ($revoked) {
                Cache::put($this->blacklistKey((string) $jti), true, 60);

                return true;
            }
        } catch (Throwable) {
            return false;
        }

        return false;
    }

    /**
     * Mencabut satu sesi/perangkat beserta tokennya.
     */
    public function revokeSession(AuthSession $session, ?string $reason = null): void
    {
        if ($session->revoked_at === null) {
            $session->forceFill([
                'revoked_at' => now(),
                'revoked_reason' => $reason ?? 'logout',
            ])->save();
        }

        $this->blacklistToken((object) [
            'jti' => $session->access_jti,
            'exp' => now()->addMinutes((int) config('jwt.ttl'))->getTimestamp(),
        ], $reason);

        $this->blacklistToken((object) [
            'jti' => $session->refresh_jti,
            'exp' => now()->addMinutes((int) config('jwt.refresh_ttl'))->getTimestamp(),
        ], $reason);
    }

    /**
     * Mencabut seluruh sesi milik user. Bila $incrementVersion true, seluruh token
     * lama (termasuk access token lepas) langsung tidak berlaku.
     */
    public function revokeAllSessions(User $user, ?string $reason = null, bool $incrementVersion = true): void
    {
        $sessions = AuthSession::where('user_id', $user->getKey())
            ->whereNull('revoked_at')
            ->get();

        foreach ($sessions as $session) {
            $session->forceFill([
                'revoked_at' => now(),
                'revoked_reason' => $reason ?? 'dicabut',
            ])->save();
        }

        if ($incrementVersion) {
            $user->forceFill(['auth_version' => ((int) $user->auth_version) + 1])->saveQuietly();
        }
    }

    public function touchSession(string $sessionId): void
    {
        AuthSession::whereKey($sessionId)
            ->where(function ($query) {
                $query->whereNull('last_active_at')
                    ->orWhere('last_active_at', '<', now()->subMinute());
            })
            ->update(['last_active_at' => now()]);
    }

    private function assertUserStillValid(User $user, object $claims): void
    {
        if (! $user->isActive()) {
            throw new RuntimeException('Akun sudah dinonaktifkan.');
        }

        if (isset($claims->ver) && (int) $claims->ver !== (int) $user->auth_version) {
            throw new RuntimeException('Sesi sudah tidak berlaku karena perubahan keamanan akun.');
        }
    }

    private function encodeToken(User $user, string $type, string $jti, ?string $sessionId, int $expiresAt): array
    {
        $now = time();
        $ttlMinutes = $type === 'refresh'
            ? (int) config('jwt.refresh_ttl')
            : (int) config('jwt.ttl');

        $payload = [
            'iss' => config('jwt.issuer'),
            'aud' => config('jwt.audience'),
            'sub' => (string) $user->getKey(),
            'role' => $user->role,
            'type' => $type,
            'jti' => $jti,
            'ver' => (int) $user->auth_version,
            'iat' => $now,
            'nbf' => $now,
            'exp' => $expiresAt,
        ];

        if ($sessionId) {
            $payload['sid'] = $sessionId;
        }

        $token = JWT::encode($payload, $this->secret(), (string) config('jwt.algo'));

        return [
            'token' => $token,
            'token_type' => 'Bearer',
            'expires_in' => $ttlMinutes * 60,
            'expires_at' => date(DATE_ATOM, $expiresAt),
        ];
    }

    private function blacklistKey(string $jti): string
    {
        return 'jwt:blacklist:'.$jti;
    }

    private function secret(): string
    {
        $secret = (string) config('jwt.secret');

        if ($secret === '') {
            throw new RuntimeException('JWT secret belum dikonfigurasi.');
        }

        return $secret;
    }
}
