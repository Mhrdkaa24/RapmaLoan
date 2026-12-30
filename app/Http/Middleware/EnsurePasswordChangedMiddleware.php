<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordChangedMiddleware
{
    /**
     * Memaksa pengguna yang dibuat admin/akun demo untuk mengganti password lebih dulu.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->must_change_password) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Anda wajib mengganti password terlebih dahulu sebelum melanjutkan.',
                    'redirect' => route('password.force'),
                ], 423);
            }

            return redirect()
                ->route('password.force')
                ->with('status', 'Anda wajib mengganti password terlebih dahulu sebelum melanjutkan.');
        }

        return $next($request);
    }
}
