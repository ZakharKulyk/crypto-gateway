<?php


declare(strict_types=1);

namespace App\Modules\Auth;

use App\Modules\Merchants\Application\Service\MerchantAuthService;
use App\Modules\Merchants\Application\Service\Implementations\MerchantAuthServiceImplementation;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
    }

}
