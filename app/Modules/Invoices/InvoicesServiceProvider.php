<?php

declare(strict_types=1);

namespace App\Modules\Invoices;

use App\Modules\Invoices\Application\Service\Implementation\InvoiceServiceImplementation;
use App\Modules\Invoices\Application\Service\Implementation\PaymentUriGeneratorServiceImplementation;
use App\Modules\Invoices\Application\Service\InvoiceService;
use App\Modules\Invoices\Application\Service\PaymentUriGeneratorService;
use App\Modules\Invoices\Domain\Models\Invoice;
use App\Modules\Invoices\Domain\Policies\InvoicePolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class InvoicesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(
            InvoiceService::class,
            InvoiceServiceImplementation::class
        );

        $this->app->bind(
            PaymentUriGeneratorService::class,
            PaymentUriGeneratorServiceImplementation::class
        );
    }


    public function boot(): void
    {
        Gate::policy(Invoice::class, InvoicePolicy::class);

        Route::middleware('api')
            ->prefix('api')
            ->group(__DIR__ . '/routes.php');

    }

}
