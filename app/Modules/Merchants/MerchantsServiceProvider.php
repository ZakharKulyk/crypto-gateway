<?php

declare(strict_types=1);

namespace App\Modules\Merchants;

use Illuminate\Support\ServiceProvider;

class MerchantsServiceProvider extends ServiceProvider
{

    public function register(): void
    {

    }

    public function boot(): void
    {
        require __DIR__ . '/routes.php';
    }

}
