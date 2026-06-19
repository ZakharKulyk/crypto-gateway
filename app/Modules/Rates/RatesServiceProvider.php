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

            $baseUrl = config('services.go_rates.base_url', 'http://localhost:8080');

            return new GoRatesClient($baseUrl);
        });
    }

    public function boot(): void
    {
        Http::fake([
            'localhost:8080/rates' => Http::response([
                'BTC' => ['usd' => 65000.0, 'source' => 'binance', 'updated_at' => now()->toISOString()],
                'ETH' => ['usd' => 3200.0, 'source' => 'binance', 'updated_at' => now()->toISOString()],
                'USDT' => ['usd' => 1.0, 'source' => 'coingecko', 'updated_at' => now()->toISOString()],
                '_meta' => ['fetched_at' => now()->toISOString(), 'stale' => false]
            ], 200),
            'localhost:8080/health' => Http::response([], 200),
        ]);
    }
}
