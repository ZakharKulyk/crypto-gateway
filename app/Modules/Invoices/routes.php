<?php

declare(strict_types=1);

use App\Modules\Invoices\Http\Controllers\Api\V1\InvoiceHistoryController;
use App\Modules\Invoices\Http\Controllers\Api\V1\InvoicesController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {

    Route::middleware([
        'throttle:merchant_api_limiter',
        'auth:merchant_api'
    ])->group(function () {
        Route::post('invoices', [InvoicesController::class, 'create']);
    });
});

Route::middleware([
    'throttle:merchant_api_limiter',
    'auth:merchant_api'
])->group(function () {
    Route::get('invoices/history', [InvoiceHistoryController::class, 'index']);
    Route::get('invoices/history/export', [InvoiceHistoryController::class, 'export']);
});
