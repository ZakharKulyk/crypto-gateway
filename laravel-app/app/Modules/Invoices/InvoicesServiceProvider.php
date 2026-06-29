<?php

declare(strict_types=1);

namespace App\Modules\Invoices;

use App\Modules\Invoices\Application\Services\Blockchain\BitcoinBlockchainStrategy;
use App\Modules\Invoices\Application\Services\Blockchain\BitcoinScannerInterface;
use App\Modules\Invoices\Application\Services\Blockchain\BlockchainStrategyFactory;
use App\Modules\Invoices\Application\Services\Blockchain\BlockchainStrategyInterface;
use App\Modules\Invoices\Application\Services\Blockchain\EthereumBlockchainStrategy;
use App\Modules\Invoices\Application\Services\Blockchain\EthereumScannerInterface;
use App\Modules\Invoices\Application\Services\Blockchain\TronScannerInterface;
use App\Modules\Invoices\Application\Services\Blockchain\UsdtTrc20BlockchainStrategy;
use App\Modules\Invoices\Application\Services\Implementations\InvoiceHistoryServiceImplementation;
use App\Modules\Invoices\Application\Services\Implementations\InvoiceServiceImplementation;
use App\Modules\Invoices\Application\Services\Implementations\PaymentUriGeneratorServiceImplementation;
use App\Modules\Invoices\Application\Services\InvoiceHistoryService;
use App\Modules\Invoices\Application\Services\InvoiceService;
use App\Modules\Invoices\Application\Services\PaymentUriGeneratorService;
use App\Modules\Invoices\Domain\Models\Invoice;
use App\Modules\Invoices\Domain\Policies\InvoicePolicy;
use App\Modules\Invoices\Infrastructure\Clients\MempoolBitcoinClient;
use App\Modules\Invoices\Infrastructure\Clients\EtherscanClient;
use App\Modules\Invoices\Infrastructure\Clients\TronGridUsdtClient;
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

        $this->app->singleton(
            EthereumScannerInterface::class,
            EtherscanClient::class
        );

        $this->app->bind(
            InvoiceHistoryService::class,
            InvoiceHistoryServiceImplementation::class
        );

        $this->app->bind(
            BitcoinScannerInterface::class,
            MempoolBitcoinClient::class,
        );

        $this->app->bind(
            TronScannerInterface::class,
            TronGridUsdtClient::class,
        );


        $this->app->singleton(EthereumBlockchainStrategy::class);
        $this->app->singleton(BitcoinBlockchainStrategy::class);
        $this->app->singleton(UsdtTrc20BlockchainStrategy::class, function ($app) {
            return new UsdtTrc20BlockchainStrategy(
                tronScanner: $app->make(TronScannerInterface::class),
                usdtContractAddress: config('services.tron.usdt_contract'),
            );
        });


        $this->app->singleton(BlockchainStrategyFactory::class, function ($app) {
            return new BlockchainStrategyFactory(
                $app->make(EthereumBlockchainStrategy::class),
                $app->make(BitcoinBlockchainStrategy::class),
                $app->make(UsdtTrc20BlockchainStrategy::class)
            );
        });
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
                    ->everyThirtySeconds()
                    ->withoutOverlapping();


                $schedule->command('invoices:dispatch-scanners')
                    ->everyThirtySeconds()
                    ->withoutOverlapping();
            });
        }

        Gate::policy(Invoice::class, InvoicePolicy::class);

        Route::middleware('api')
            ->prefix('api')
            ->group(__DIR__ . '/routes.php');
    }
}
