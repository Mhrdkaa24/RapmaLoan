<?php

namespace App\Http\Middleware;

use App\Support\ActivityLogger;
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
            ActivityLogger::catat(
                'akses_ditolak',
                'Percobaan mengakses fitur tanpa hak: '.$request->method().' '.$request->path(),
                $user,
                [],
                ['role_dibutuhkan' => implode(',', $roles), 'role_pengguna' => $user?->role],
                'ditolak',
                $user,
                $request
            );

            $message = $roles === ['peminjam']
                ? 'Akses ditolak. Fitur ini hanya untuk peminjam.'
                : 'Akses ditolak. Fitur ini hanya untuk admin dan developer.';

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                ], 403);
            }

            abort(403, $message);
        }

        return $next($request);
    }
}
