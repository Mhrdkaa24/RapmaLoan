<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class JwtRoleMiddleware
{
    /**
     * Membatasi akses berdasarkan role user.
     * Contoh pemakaian: middleware('jwt.role:admin,developer')
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! in_array($user->role, $roles, true)) {
            return response()->json([
                'message' => 'Akses ditolak. Role Anda tidak diizinkan.',
            ], 403);
        }

        return $next($request);
    }
}
