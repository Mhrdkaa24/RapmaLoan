<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\JwtService;
use App\Support\JwtCookie;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

class JwtWebMiddleware
{
    public function __construct(private JwtService $jwt) {}

    /**
     * Mengautentikasi halaman web dari cookie JWT (access token),
     * dan otomatis memperbarui token bila access token kedaluwarsa.
     */
    public function handle(Request $request, Closure $next): Response
    {
        Auth::guard('web')->forgetUser();
        $request->setUserResolver(fn () => null);

        $token = $request->bearerToken() ?: $request->cookie(JwtCookie::ACCESS);
        $claims = null;
        $user = null;
        $newTokens = null;

        if (is_string($token) && $token !== '') {
            try {
                $claims = $this->jwt->decodeToken($token, 'access');
                $user = User::find($claims->sub);
            } catch (RuntimeException) {
                $user = null;
            }
        }

        if (! $user) {
            $refresh = $request->cookie(JwtCookie::REFRESH);

            if (is_string($refresh) && $refresh !== '') {
                try {
                    $refreshClaims = $this->jwt->decodeToken($refresh, 'refresh');
                    $refreshUser = User::find($refreshClaims->sub);

                    if ($refreshUser) {
                        // Rotasi refresh token: token lama langsung tidak berlaku.
                        $this->jwt->blacklistToken($refreshClaims);
                        $newTokens = $this->jwt->issueTokenPair($refreshUser);
                        $user = $refreshUser;
                    }
                } catch (RuntimeException) {
                    $user = null;
                }
            }
        }

        if ($user) {
            Auth::guard('web')->setUser($user);
            $request->setUserResolver(fn () => $user);
            $request->attributes->set('jwt_token', $token);

            if ($claims) {
                $request->attributes->set('jwt_claims', $claims);
            }
        }

        $response = $next($request);

        if ($newTokens) {
            JwtCookie::attach($response, $newTokens, $request);
        }

        return $response;
    }
}
