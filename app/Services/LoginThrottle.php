<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

class LoginThrottle
{
    /**
     * Sisa waktu penguncian dalam detik, atau null bila tidak terkunci.
     */
    public function lockedSeconds(string $email, ?string $ip): ?int
    {
        $until = Cache::get($this->lockKey($email, $ip));

        if (! $until) {
            return null;
        }

        $seconds = (int) $until - time();

        return $seconds > 0 ? $seconds : null;
    }

    public function recordFailure(string $email, ?string $ip): void
    {
        $key = $this->attemptKey($email, $ip);
        $attempts = (int) Cache::get($key, 0) + 1;
        $lockSeconds = (int) config('security.login_lock_seconds', 900);

        Cache::put($key, $attempts, $lockSeconds);

        if ($attempts >= (int) config('security.login_max_attempts', 5)) {
            Cache::put($this->lockKey($email, $ip), time() + $lockSeconds, $lockSeconds);
            Cache::forget($key);
        }
    }

    public function clear(string $email, ?string $ip): void
    {
        Cache::forget($this->attemptKey($email, $ip));
        Cache::forget($this->lockKey($email, $ip));
    }

    public function attempts(string $email, ?string $ip): int
    {
        return (int) Cache::get($this->attemptKey($email, $ip), 0);
    }

    private function attemptKey(string $email, ?string $ip): string
    {
        return 'login:attempts:'.sha1(strtolower(trim($email)).'|'.($ip ?? 'unknown'));
    }

    private function lockKey(string $email, ?string $ip): string
    {
        return 'login:locked:'.sha1(strtolower(trim($email)).'|'.($ip ?? 'unknown'));
    }
}
