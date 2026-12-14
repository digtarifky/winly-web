<?php

use App\Support\SecurityLog;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(
            at: '*',
            headers: Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_HOST
                | Request::HEADER_X_FORWARDED_PORT
                | Request::HEADER_X_FORWARDED_PROTO,
        );

        $middleware->alias([
            'role' => \App\Http\Middleware\EnsureHasRole::class,
            'role.peserta' => \App\Http\Middleware\EnsureIsPeserta::class,
            'role.penyelenggara' => \App\Http\Middleware\EnsureIsPenyelenggara::class,
            'role.admin' => \App\Http\Middleware\EnsureIsAdmin::class,
        ]);

        // Security headers untuk semua response web.
        $middleware->web(append: [
            \App\Http\Middleware\SecurityHeaders::class,
        ]);

        $middleware->replace(
            \Illuminate\Auth\Middleware\Authenticate::class,
            \App\Http\Middleware\Authenticate::class,
        );

        $middleware->preventRequestForgery(except: [
            'webhooks/xendit',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Catat request yang kena rate limit (HTTP 429) ke log keamanan.
        // Callback tidak mengembalikan response, jadi tampilan 429 bawaan Laravel tetap dipakai.
        $exceptions->render(function (ThrottleRequestsException $e, Request $request) {
            SecurityLog::throttled($request);
        });
    })->create();

if (isset($_ENV['VERCEL']) || getenv('VERCEL')) {
    $app->useStoragePath('/tmp/storage');
}

return $app;