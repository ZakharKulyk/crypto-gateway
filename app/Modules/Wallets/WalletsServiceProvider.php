<?php

declare(strict_types=1);


namespace App\Modules\Wallets;


use Illuminate\Support\ServiceProvider;

class WalletsServiceProvider extends ServiceProvider
{

    public function register(): void
    {

    }

    public function boot(): void
    {
        require __DIR__ . '/routes.php';
    }

}
