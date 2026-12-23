<?php

use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Production sits behind Cloudflare → Caddy → nginx; trust forwarded headers.
        $middleware->trustProxies(at: '*');

        $middleware->web(append: [
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Authenticated users without the required role are bounced back to the
        // dashboard with a clear flash message instead of a raw 403 error page.
        // Gate denials arrive here as HttpException(403) because the framework
        // converts AuthorizationException before custom renderers run.
        $exceptions->render(function (HttpException $e, Request $request) {
            if ($e->getStatusCode() === 403 && $request->user() && ! $request->expectsJson()) {
                return redirect()
                    ->route('dashboard')
                    ->with('error', 'Akses ditolak: Anda tidak memiliki hak akses ke halaman tersebut.');
            }

            return null;
        });
    })->create();
