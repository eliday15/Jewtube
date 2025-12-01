<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

error_reporting(E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED);

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php'
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Trust proxies for proper HTTPS detection behind reverse proxies
        $middleware->trustProxies(at: '*');

        $middleware->group('web', [
            \Illuminate\Session\Middleware\StartSession::class,
            \Illuminate\View\Middleware\ShareErrorsFromSession::class,
        ]);
        $middleware->validateCsrfTokens();

        // Register Firebase token authentication middleware for mobile API
        $middleware->alias([
            'auth.firebase' => \App\Http\Middleware\AuthenticateFirebaseToken::class,
            'auth.firebase.optional' => \App\Http\Middleware\OptionalFirebaseAuth::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {})->create();