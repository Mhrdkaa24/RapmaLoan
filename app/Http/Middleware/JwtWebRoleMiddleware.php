<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class JwtWebRoleMiddleware
{
    /**
     * Membatasi akses berdasarkan role user dari JWT.
     * Contoh: middleware('jwt.web.role:admin,developer')
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! in_array($user->role, $roles, true)) {
            return response()->json([
                'message' => 'Akses ditolak. Fitur ini hanya untuk admin dan developer.',
            ], 403);
        }

        return $next($request);
    }
}
