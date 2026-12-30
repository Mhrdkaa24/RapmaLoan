<?php

namespace App\Support;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Throwable;

class ActivityLogger
{
    /**
     * Mencatat aktivitas penting keamanan/bisnis ke tabel activity_logs.
     *
     * @param array<string, mixed> $old
     * @param array<string, mixed> $new
     */
    public static function catat(
        string $aksi,
        ?string $deskripsi = null,
        ?Model $subject = null,
        array $old = [],
        array $new = [],
        string $status = 'berhasil',
        ?User $actor = null,
        ?Request $request = null
    ): void {
        try {
            $request ??= app()->bound('request') ? request() : null;
            $actor ??= (app()->bound('auth') ? auth()->user() : null);
            $actor = $actor instanceof User ? $actor : null;

            ActivityLog::create([
                'user_id' => $actor?->id,
                'actor_name' => $actor?->name,
                'actor_email' => $actor?->email,
                'actor_role' => $actor?->role,
                'aksi' => $aksi,
                'deskripsi' => $deskripsi,
                'subject_type' => $subject ? $subject::class : null,
                'subject_id' => $subject?->getKey(),
                'old_values' => $old ?: null,
                'new_values' => $new ?: null,
                'status' => $status,
                'ip_address' => $request?->ip(),
                'user_agent' => $request?->userAgent(),
            ]);
        } catch (Throwable) {
            // Audit log tidak boleh menggagalkan alur utama pengguna.
        }
    }

    /**
     * Mengubah label perangkat dari user agent menjadi ringkasan singkat.
     */
    public static function deviceLabel(?string $userAgent): string
    {
        $ua = strtolower((string) $userAgent);

        $browser = match (true) {
            str_contains($ua, 'edg/') => 'Microsoft Edge',
            str_contains($ua, 'opr/') || str_contains($ua, 'opera') => 'Opera',
            str_contains($ua, 'chrome/') => 'Chrome',
            str_contains($ua, 'firefox/') => 'Firefox',
            str_contains($ua, 'safari/') => 'Safari',
            str_contains($ua, 'curl/') => 'cURL',
            default => 'Browser lain',
        };

        $os = match (true) {
            str_contains($ua, 'windows') => 'Windows',
            str_contains($ua, 'android') => 'Android',
            str_contains($ua, 'iphone') || str_contains($ua, 'ipad') => 'iOS',
            str_contains($ua, 'mac os') || str_contains($ua, 'macintosh') => 'macOS',
            str_contains($ua, 'linux') => 'Linux',
            default => 'Perangkat lain',
        };

        return $browser.' di '.$os;
    }
}
