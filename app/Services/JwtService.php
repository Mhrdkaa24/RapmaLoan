<?php

namespace App\Services;

use App\Models\User;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class JwtService
{
    /**
     * Membuat pasangan access token dan refresh token untuk user.
     */
    public function issueTokenPair(User $user): array
    {
        $access = $this->generateToken($user, 'access');
        $refresh = $this->generateToken($user, 'refresh');

        return [
            'access_token' => $access['token'],
            'refresh_token' => $refresh['token'],
            'token_type' => 'Bearer',
            'expires_in' => $access['expires_in'],
            'expires_at' => $access['expires_at'],
            'user' => $user,
        ];
    }

    /**
     * Membuat satu token JWT.
     */
    public function generateToken(User $user, string $type = 'access'): array
    {
        $now = time();
        $ttlMinutes = $type === 'refresh'
            ? (int) config('jwt.refresh_ttl')
            : (int) config('jwt.ttl');
        $expiresAt = $now + ($ttlMinutes * 60);

        $payload = [
            'iss' => config('jwt.issuer'),
            'aud' => config('jwt.audience'),
            'sub' => (string) $user->getKey(),
            'role' => $user->role,
            'type' => $type,
            'jti' => (string) Str::uuid(),
            'iat' => $now,
            'nbf' => $now,
            'exp' => $expiresAt,
        ];

        $token = JWT::encode($payload, $this->secret(), (string) config('jwt.algo'));

        return [
            'token' => $token,
            'token_type' => 'Bearer',
            'expires_in' => $ttlMinutes * 60,
            'expires_at' => date(DATE_ATOM, $expiresAt),
        ];
    }

    /**
     * Memverifikasi token dan mengembalikan klaimnya.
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

        if (($claims->type ?? null) !== $expectedType) {
            throw new RuntimeException('Tipe token tidak valid.');
        }

        if ($this->isBlacklisted($claims)) {
            throw new RuntimeException('Token sudah tidak berlaku.');
        }

        return $claims;
    }

    /**
     * Memasukkan token ke blacklist sampai masa berlakunya habis (logout).
     */
    public function blacklistToken(object $claims): void
    {
        $jti = $claims->jti ?? null;
        if (! $jti) {
            return;
        }

        $ttl = max(1, (int) ($claims->exp ?? time()) - time());
        Cache::put($this->blacklistKey($jti), true, $ttl);
    }

    public function isBlacklisted(object $claims): bool
    {
        $jti = $claims->jti ?? null;

        return $jti ? Cache::has($this->blacklistKey($jti)) : false;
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
