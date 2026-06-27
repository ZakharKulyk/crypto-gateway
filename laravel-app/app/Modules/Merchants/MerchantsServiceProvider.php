<?php

declare(strict_types=1);

namespace App\Modules\Merchants;

use App\Modules\Invoices\Domain\Events\InvoiceCreated;
use App\Modules\Invoices\Domain\Events\InvoiceStatusChanged;
use App\Modules\Merchants\Application\Listeners\SendInvoiceCreatedNotification;
use App\Modules\Merchants\Application\Listeners\SendInvoiceStatusChangedNotification;
use App\Modules\Merchants\Application\Notification\InvoiceStatusChangedNotification;
use App\Modules\Merchants\Application\Service\Implementations\MerchantAuthServiceImplementation;
use App\Modules\Merchants\Application\Service\MerchantAuthService;
use App\Modules\Merchants\Infrastructure\Console\ActivateMerchantCommand;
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

        if ($this->app->runningInConsole()) {
            $this->commands([
                ActivateMerchantCommand::class,
            ]);
        }

        Event::listen(
            InvoiceCreated::class,
            SendInvoiceCreatedNotification::class,
        );

        Event::listen(
            InvoiceStatusChanged::class,
            SendInvoiceStatusChangedNotification::class
        );

        Route::middleware('api')
            ->prefix('api')
            ->group(__DIR__ . '/routes.php');

    }

}
