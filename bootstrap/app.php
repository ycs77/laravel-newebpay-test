<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Ycs77\NewebPay\Exceptions\NewebPayException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->preventRequestForgery(except: [
            '/payment/return/callback',
            '/payment/notify/callback',
            '/payment/customer/callback',
            '/payment/period/return/callback',
            '/payment/period/notify/callback',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api', 'api/*', 'payment/period/*') || $request->expectsJson(),
        );

        $exceptions->render(function (NewebPayException $e, Request $request) {
            if ($request->is('payment/period/*')) {
                return response()->json([
                    'status' => $e->getApiStatus(),
                    'message' => $e->getApiMessage(),
                ], 422);
            }
        });
    })
    ->create();
