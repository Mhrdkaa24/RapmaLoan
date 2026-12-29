<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class JwtWebAuthMiddleware
{
    /**
     * Memastikan halaman hanya bisa diakses pemilik access token JWT yang valid.
     * JwtWebMiddleware sudah memverifikasi token dan mengisi user pada guard web.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            if ($request->is('panel', 'panel/*')) {
                return redirect()->route('admin.masuk');
            }

            $lanjut = $request->route('id');

            return redirect()->route(
                'masuk',
                is_numeric($lanjut) ? ['lanjut' => $lanjut] : []
            );
        }

        return $next($request);
    }
}
