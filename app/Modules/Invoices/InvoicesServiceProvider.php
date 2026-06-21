<?php

declare(strict_types=1);

namespace App\Modules\Invoices;

use App\Modules\Invoices\Application\Services\Blockchain\BlockChainStrategyInterface;
use App\Modules\Invoices\Application\Services\Blockchain\EthereumBlockchainStrategy;
use App\Modules\Invoices\Application\Services\Blockchain\EthereumScannerInterface;
use App\Modules\Invoices\Application\Services\Implementations\InvoiceHistoryServiceImplementation;
use App\Modules\Invoices\Application\Services\Implementations\InvoiceServiceImplementation;
use App\Modules\Invoices\Application\Services\Implementations\PaymentUriGeneratorServiceImplementation;
use App\Modules\Invoices\Application\Services\InvoiceHistoryService;
use App\Modules\Invoices\Application\Services\InvoiceService;
use App\Modules\Invoices\Application\Services\PaymentUriGeneratorService;
use App\Modules\Invoices\Domain\Models\Invoice;
use App\Modules\Invoices\Domain\Policies\InvoicePolicy;
use App\Modules\Invoices\Infrastructure\Clients\EtherscanClient;
use App\Modules\Invoices\Infrastructure\Console\DispatchInvoiceScannerCommand;
use App\Modules\Invoices\Infrastructure\Console\ExpireInvoiceCommand;
use Illuminate\Console\Scheduling\Schedule;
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

        $this->app->bind(
            BlockChainStrategyInterface::class,
            EthereumBlockchainStrategy::class
        );
        $this->app->singleton(
            EthereumScannerInterface::class,
            EtherscanClient::class
        );
        $this->app->bind(
            InvoiceHistoryService::class,
            InvoiceHistoryServiceImplementation::class
        );

    }


    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                ExpireInvoiceCommand::class,
                DispatchInvoiceScannerCommand::class,
            ]);

            $this->app->resolving(Schedule::class, function (Schedule $schedule) {

                $schedule->command('invoices:expire')
                    ->everyMinute()
                    ->withoutOverlapping();


                $schedule->command('invoices:dispatch-scanners')
                    ->everyMinute()
                    ->withoutOverlapping();
            });
        }

        Gate::policy(Invoice::class, InvoicePolicy::class);

        Route::middleware('api')
            ->prefix('api')
            ->group(__DIR__ . '/routes.php');
    }
}
