<?php

declare(strict_types=1);

namespace App\Modules\Wallets;

use App\Modules\Wallets\Application\Services\Implementations\WalletServiceImplementation;
use App\Modules\Wallets\Application\Services\WalletService;
use Illuminate\Support\ServiceProvider;

class WalletsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(WalletService::class, WalletServiceImplementation::class);

    }

    public function boot(): void
    {
        require __DIR__ . '/routes.php';
    }

}
