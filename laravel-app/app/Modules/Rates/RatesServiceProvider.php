<?php

declare(strict_types=1);

namespace App\Modules\Rates;

use App\Modules\Rates\Infrastructure\Client\GoRatesClient;
use App\Modules\Rates\Providers\RatesProvider;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\ServiceProvider;

class RatesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(RatesProvider::class, function ($app) {

            $baseUrl = config('services.go_rates.base_url', 'http://localhost:8080/api/v1');

            return new GoRatesClient($baseUrl);
        });
    }

    public function boot(): void
    {
    }
}
