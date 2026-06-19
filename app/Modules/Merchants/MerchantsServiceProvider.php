<?php

declare(strict_types=1);

namespace App\Modules\Merchants;

use App\Modules\Invoices\Domain\Events\InvoiceCreated;
use App\Modules\Merchants\Application\Listeners\SendInvoiceCreatedNotification;
use App\Modules\Merchants\Application\Service\Implementations\MerchantAuthServiceImplementation;
use App\Modules\Merchants\Application\Service\MerchantAuthService;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class MerchantsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(
            MerchantAuthService::class,
            MerchantAuthServiceImplementation::class
        );
    }

    public function boot(): void
    {
        Event::listen(
            InvoiceCreated::class,
            SendInvoiceCreatedNotification::class,
        );

        Route::middleware('api')
            ->prefix('api')
            ->group(__DIR__ . '/routes.php');

    }

}
