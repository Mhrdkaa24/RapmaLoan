<?php

use App\Http\Middleware\EnsureEmailVerifiedMiddleware;
use App\Http\Middleware\EnsurePasswordChangedMiddleware;
use App\Http\Middleware\ForceHttpsMiddleware;
use App\Http\Middleware\JwtWebAuthMiddleware;
use App\Http\Middleware\JwtWebMiddleware;
use App\Http\Middleware\JwtWebRoleMiddleware;
use App\Http\Middleware\SecurityHeadersMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            ForceHttpsMiddleware::class,
            JwtWebMiddleware::class,
            SecurityHeadersMiddleware::class,
        ]);

        $middleware->alias([
            'jwt.web.auth' => JwtWebAuthMiddleware::class,
            'jwt.web.role' => JwtWebRoleMiddleware::class,
            'jwt.web.password' => EnsurePasswordChangedMiddleware::class,
            'jwt.web.verified' => EnsureEmailVerifiedMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
