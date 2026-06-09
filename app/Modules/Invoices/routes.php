<?php

declare(strict_types=1);

use App\Modules\Invoices\Http\Controllers\Api\V1\InvoicesController;
use Illuminate\Support\Facades\Route;

Route::prefix('invoices')
    ->middleware(['auth:merchant_api'])
    ->group(function () {
        Route::post('', [InvoicesController::class, 'create']);
    });
