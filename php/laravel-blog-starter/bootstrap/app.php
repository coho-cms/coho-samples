<?php

use Coho\Delivery\DeliveryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void
    {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void
    {
        // Coho could not be read: the wrong project, ref or credential, or it is unreachable.
        // The log has what Coho said; the visitor is told only that the page could not be shown.
        $exceptions->render(function (DeliveryException $problem)
        {
            return config('app.debug') ? null : response()->view('errors.502', [], 502);
        });
    })
    ->create();
