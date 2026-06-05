<?php

declare(strict_types=1);

use App\Modules\Merchants\Http\Api\V1\AuthMerchantController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('merchant/register', [AuthMerchantController::class, 'register']);
    Route::post('merchant/login', [AuthMerchantController::class, 'login']);
    Route::post('merchant/logout', [AuthMerchantController::class, 'logout'])->middleware('auth:sanctum');
});
