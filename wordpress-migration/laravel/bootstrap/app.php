<?php

use App\Http\Controllers\EnquiryController;
use App\Http\Middleware\Language;
use Coho\Delivery\DeliveryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void
    {
        $middleware->web(prepend: [Language::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void
    {
        // Coho could not be read: the wrong project, ref or credential, or it is unreachable.
        // The log has what Coho said; the visitor is told only that the page could not be shown.
        $exceptions->render(function (DeliveryException $problem)
        {
            return config('app.debug') ? null : response()->view('errors.502', [], 502);
        });

        // A form that was open for so long that its token has expired. Laravel's own page for this
        // is a dead end, and what somebody typed is gone. This gives it back, with a new token.
        $exceptions->render(function (HttpException $problem, Request $request)
        {
            return $problem->getStatusCode() === 419 ? EnquiryController::refused($request, __('This page had been open for a long time. Your answers are still here, so send it again.')) : null;
        });
    })
    ->create();
