<?php

declare(strict_types=1);

use App\Modules\Invoices\Domain\Events\InvoiceCreated;
use App\Modules\Merchants\Application\Listeners\SendInvoiceCreatedNotification;
use App\Modules\Merchants\Http\Middleware\EnsureMerchantActive;
use App\Modules\Wallets\Domain\Exceptions\WalletNotFoundException;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;


return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'merchant.active' => EnsureMerchantActive::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->respond(function (Response $response, \Throwable $e) {
            if ($e instanceof WalletNotFoundException) {
                return response()->json([
                    'message' => $e->getMessage()
                ], 404);
            }
            return $response;
        });
    })
    ->booting(function () {
        RateLimiter::for('merchant_api_limiter', function (Request $request) {
            $merchant = $request->user('merchant_api');

            // if merchant is authenticated we bound his requests limit to his unique id.
            // if route is public we bound requests to his ip.
            $key = $merchant ? 'merchant_' . $merchant->id : $request->ip();

            return Limit::perMinute(60)->by($key)->response(function (Request $request) {
                return response()->json([
                    'message' => 'Too many requests. Rate limit exceeded (60 requests per minute).'
                ], 429);
            });
        });
    })
    ->create();
