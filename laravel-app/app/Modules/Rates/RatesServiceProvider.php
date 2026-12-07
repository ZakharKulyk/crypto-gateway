<?php

declare(strict_types=1);

namespace App\Modules\Rates;

use App\Modules\Rates\Infrastructure\Client\GoRatesClient;
use App\Modules\Rates\Providers\RatesProvider;
use Illuminate\Support\ServiceProvider;

class RatesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(RatesProvider::class, static function (): GoRatesClient {
            return new GoRatesClient(
                baseUrl: (string) config('services.go_rates.base_url'),
                timeoutSeconds: (int) config('services.go_rates.timeout'),
            );
        });
    }
}
