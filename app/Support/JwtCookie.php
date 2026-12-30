<?php

namespace App\Support;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class JwtCookie
{
    public const ACCESS = 'access_token';

    public const REFRESH = 'refresh_token';

    /**
     * Menyimpan pasangan token JWT ke cookie HttpOnly.
     */
    public static function attach(Response $response, array $tokens, ?Request $request = null): void
    {
        $secure = (bool) config('session.secure', false) || ($request ?? request())->isSecure();

        $response->headers->setCookie(cookie(
            self::ACCESS,
            $tokens['access_token'],
            (int) config('jwt.ttl'),
            '/',
            null,
            $secure,
            true,
            false,
            'lax'
        ));

        $response->headers->setCookie(cookie(
            self::REFRESH,
            $tokens['refresh_token'],
            (int) config('jwt.refresh_ttl'),
            '/',
            null,
            $secure,
            true,
            false,
            'lax'
        ));
    }

    /**
     * Menghapus cookie token JWT dari browser.
     */
    public static function clear(Response $response): void
    {
        $response->headers->setCookie(cookie()->forget(self::ACCESS, '/'));
        $response->headers->setCookie(cookie()->forget(self::REFRESH, '/'));
    }
}
