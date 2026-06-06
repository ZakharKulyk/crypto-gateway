<?php

declare(strict_types=1);

namespace App\Modules\Users;

use Illuminate\Support\ServiceProvider;

class UsersServiceProvider extends ServiceProvider
{
    public function register(): void
    {

    }

    public function boot(): void
    {
        require __DIR__ . '/routes.php';
    }
}
