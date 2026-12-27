<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\JwtService;
use Closure;
use Illuminate\Http\Request;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

class JwtMiddleware
{
    public function __construct(private JwtService $jwt) {}

    /**
     * Memastikan request memiliki Bearer token JWT yang valid.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if (! $token) {
            return response()->json([
                'message' => 'Token autentikasi tidak ditemukan.',
            ], 401);
        }

        try {
            $claims = $this->jwt->decodeToken($token, 'access');
        } catch (RuntimeException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 401);
        }

        $user = User::find($claims->sub);

        if (! $user) {
            return response()->json([
                'message' => 'Pengguna tidak ditemukan.',
            ], 401);
        }

        $request->attributes->set('jwt_claims', $claims);
        $request->attributes->set('jwt_token', $token);
        $request->setUserResolver(fn () => $user);

        return $next($request);
    }
}
