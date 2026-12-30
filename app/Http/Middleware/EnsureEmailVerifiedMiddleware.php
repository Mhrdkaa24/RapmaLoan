<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureEmailVerifiedMiddleware
{
    /**
     * Membatasi fitur peminjaman hanya untuk akun yang emailnya sudah terverifikasi.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->hasVerifiedEmail()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Email Anda belum terverifikasi. Silakan verifikasi email terlebih dahulu.',
                ], 403);
            }

            return redirect()
                ->route('verification.notice')
                ->with('status', 'Silakan verifikasi email Anda terlebih dahulu sebelum mengajukan peminjaman.');
        }

        return $next($request);
    }
}
