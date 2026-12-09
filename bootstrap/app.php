<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->alias([
            'sentry.auth' => \App\Http\Middleware\SentryAuthenticate::class,
            'belajar.auth' => \App\Http\Middleware\BelajarAuthenticate::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->report(function (\Throwable $e) {
            if (app()->environment('production')) {
                $msg = str_replace(["\r", "\n"], ' ', $e->getMessage());
                error_log(sprintf(
                    '[SENTRY-ERR] %s: %s @ %s:%d',
                    $e::class,
                    mb_substr($msg, 0, 500),
                    $e->getFile(),
                    $e->getLine()
                ));
                $trace = array_slice($e->getTrace(), 0, 5);
                foreach ($trace as $i => $frame) {
                    error_log(sprintf(
                        '[SENTRY-TRACE #%d] %s:%s (%s)',
                        $i,
                        $frame['file'] ?? '-',
                        $frame['line'] ?? '-',
                        $frame['function'] ?? '-'
                    ));
                }

                return false;
            }

            return true;
        });
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
