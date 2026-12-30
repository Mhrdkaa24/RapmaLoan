<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ForceHttpsMiddleware
{
    /**
     * Mengalihkan seluruh request ke HTTPS saat produksi (RAPMA_FORCE_HTTPS=true).
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (config('security.force_https')
            && ! app()->environment(['local', 'testing'])
            && ! $request->isSecure()
            && ! $request->expectsJson()) {
            return redirect()->away('https://'.$request->getHost().$request->getRequestUri(), 301);
        }

        return $next($request);
    }
}
