<?php

declare(strict_types=1);


namespace Rates\Client;

use App\Modules\Rates\Domain\Dto\RatesResponse;
use App\Modules\Rates\Domain\Exceptions\RateUnavailableException;
use App\Modules\Rates\Domain\ValueObjects\CurrencyRate;
use App\Modules\Rates\Infrastructure\Client\GoRatesClient;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Mockery;
use Tests\TestCase;

class GoRatesClientTest extends TestCase
{
    private string $baseUrl = 'http://fake-go-service.local';
    private GoRatesClient $client;

    protected function setUp(): void
    {
        parent::setUp();
        $this->client = new GoRatesClient($this->baseUrl);
    }

    public function test_successfully_fetches_rates_from_service_and_caches_them(): void
    {
        Cache::spy();

        Http::fake([
            "{$this->baseUrl}/rates" => Http::response([
                'BTC' => ['usd' => '65000.50', 'source' => 'binance', 'updated_at' => now()->toISOString()],
                'ETH' => ['usd' => '3200.00', 'source' => 'coingecko', 'updated_at' => now()->toISOString()],
                'USDT' => ['usd' => '1.00', 'source' => 'coinmarketcap', 'updated_at' => now()->toISOString()],
                '_meta' => ['fetched_at' => now()->toISOString(), 'stale' => false]
            ])
        ]);


        $response = $this->client->getRates();

        $this->assertInstanceOf(RatesResponse::class, $response);
        $this->assertFalse($response->isStale);
        $this->assertEquals('go-service', $response->source);
        $this->assertCount(3, $response->availableCurrencies());

        $ethRate = $response->get('ETH');
        $this->assertInstanceOf(CurrencyRate::class, $ethRate);
        $this->assertEquals(3200.00, $ethRate->usdRate);

        $this->assertEquals('0.03125000', $ethRate->convertFromUsd(100));

        Cache::shouldHaveReceived('put')
            ->once()
            ->with('go_rates:latest', Mockery::any(), Mockery::any());
    }

    public function test_falls_back_to_cache_when_service_fails(): void
    {
        $fakeCachedData = [
            'rates' => [
                'ETH' => [
                    'currency' => 'ETH',
                    'usd_rate' => 3000.00,
                    'source' => 'cache',
                    'updated_at' => now()->subMinutes(5)->toISOString()
                ]
            ],
            'fetched_at' => now()->subMinutes(5)->toISOString(),
            'is_stale' => true,
            'source' => 'go-service'
        ];
        Cache::put('go_rates:latest', $fakeCachedData, 90);

        Http::fake([
            "{$this->baseUrl}/rates" => Http::response('Internal Server Error', 500)
        ]);

        $response = $this->client->getRates();

        $this->assertInstanceOf(RatesResponse::class, $response);
        $this->assertTrue($response->isStale);
        $this->assertEquals('cache-fallback', $response->source);
        $this->assertEquals(3000.00, $response->get('ETH')->usdRate);
    }


    public function test_throws_exception_if_service_fails_and_cache_is_empty(): void
    {
        Cache::flush();

        Http::fake([
            "{$this->baseUrl}/rates" => Http::response([], 503)
        ]);

        $this->expectException(RateUnavailableException::class);
        $this->expectExceptionMessage('Go rates service is unavailable and no cached rates exist.');

        $this->client->getRates();
    }


    public function test_throws_exception_for_unsupported_currency(): void
    {
        $this->expectException(RateUnavailableException::class);
        $this->expectExceptionMessage('Currency [XRP] is not supported.');

        $this->client->getRate('XRP');
    }


    public function test_throws_exception_on_invalid_json_response(): void
    {
        Http::fake([
            "{$this->baseUrl}/rates" => Http::response('not-a-json-string')
        ]);

        $this->expectException(RateUnavailableException::class);

        $this->client->getRates();
    }

    public function test_healthcheck_returns_true_on_success(): void
    {
        Http::fake([
            "{$this->baseUrl}/health" => Http::response(['status' => 'OK'])
        ]);

        $this->assertTrue($this->client->isHealthy());
    }

    public function test_healthcheck_returns_false_on_failure(): void
    {
        Http::fake([
            "{$this->baseUrl}/health" => Http::response([], 500)
        ]);

        $this->assertFalse($this->client->isHealthy());
    }
}
