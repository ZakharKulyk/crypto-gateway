<?php

declare(strict_types=1);

use App\Modules\Merchants\Http\Controllers\Api\V1\Auth\AuthMerchantController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::middleware([
        'throttle:merchant_api_limiter'
    ])->group(function () {

        Route::post('merchants/register', [AuthMerchantController::class, 'register']);
        Route::post('merchants/login', [AuthMerchantController::class, 'login']);

        Route::middleware(['auth:merchant_api', 'merchant.active'])->group(function () {
            Route::post('/merchants/rotate', [AuthMerchantController::class, 'rotate']);
        });
    });
});
