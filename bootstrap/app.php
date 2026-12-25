<?php

use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\EnsureUserIsPlatformAdmin;
use App\Http\Middleware\IdentifyDoctor;
use App\Http\Middleware\SetLocale;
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
        // Trust reverse proxy headers (Railway, Cloudflare, etc.) so HTTPS, host, and client IP resolve correctly.
        $middleware->trustProxies(at: '*');

        $middleware->alias([
            'set.locale' => SetLocale::class,
            'role' => EnsureUserHasRole::class,
            'admin' => EnsureUserIsAdmin::class,
            'platform.admin' => EnsureUserIsPlatformAdmin::class,
        ]);

        // Resolve tenant BEFORE route model binding, and resolve locale for shared routes
        $middleware->web(prepend: [
            IdentifyDoctor::class,
        ]);

        $middleware->web(append: [
            SetLocale::class.':session',
        ]);

        // Payment provider webhooks must bypass CSRF token verification
        $middleware->validateCsrfTokens(except: [
            'webhooks/chargily',
            'webhooks/stripe',
            'webhooks/paypal',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })
    ->create();
