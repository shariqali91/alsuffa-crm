<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);
        $middleware->prepend(\App\Http\Middleware\ScalarQuery::class);
        $middleware->alias(['active' => \App\Http\Middleware\EnsureActive::class]);
        $middleware->redirectGuestsTo(fn () => '/login?callbackUrl=' . urlencode(request()->getRequestUri()));
        $middleware->redirectUsersTo('/dashboard');
        // External callbacks that can't carry our form token.
        $middleware->validateCsrfTokens(except: ['payments/jazzcash/return', 'cron/*']);
        // The language cookie is read before sign-in, so it isn't encrypted.
        $middleware->encryptCookies(except: ['locale']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Before the installer has run, the tables don't exist yet: show "being set up" instead of an error.
        $exceptions->render(function (\Illuminate\Database\QueryException $e) {
            if (str_contains($e->getMessage(), "doesn't exist") && !request()->is('install')) {
                return response()->view('errors.503', [], 503);
            }
        });
        $exceptions->dontReport([]);
    })->create();
