<?php

declare(strict_types=1);

namespace App\Modules\Payments;

use Illuminate\Support\ServiceProvider;

class PaymentsServiceProvider extends ServiceProvider
{

    public function register(): void
    {

    }

    public function boot(): void
    {
        require __DIR__ . '/routes.php';
    }
}
