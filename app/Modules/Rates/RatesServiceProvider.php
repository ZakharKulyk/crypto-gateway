<?php

declare(strict_types=1);

namespace App\Modules\Rates;

use Illuminate\Support\ServiceProvider;

class RatesServiceProvider extends ServiceProvider
{
    public function register(): void
    {

    }

    public function boot(): void
    {
        require __DIR__ . '/routes.php';
    }
}
