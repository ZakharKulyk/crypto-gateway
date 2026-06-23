<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Rates\Infrastructure\Client;

use App\Modules\Rates\Domain\Dto\RatesResponse;
use App\Modules\Rates\Domain\Exceptions\RateUnavailableException;
use App\Modules\Rates\Domain\ValueObjects\CurrencyRate;
use App\Modules\Rates\Infrastructure\Client\GoRatesClient;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GoRatesClientTest extends TestCase
{
    private string $baseUrl = 'http://go-rates-service/api/v1';
    private GoRatesClient $client;

    protected function setUp(): void
    {
        parent::setUp();
        $this->client = new GoRatesClient($this->baseUrl);
        Cache::flush();
    }
    public function test_successfully_parses_rates_response_into_internal_structures(): void
    {
        $mockPayload = [
            "BTC" => [
                "usd" => 62337.09,
                "source" => "binance",
                "updated_at" => "2026-06-23T19:44:13.178847947Z"
            ],
            "ETH" => [
                "usd" => 1659.01,
                "source" => "binance",
                "updated_at" => "2026-06-23T19:44:13.178847947Z"
            ],
            "USDT" => [
                "usd" => 0.998753,
                "source" => "coingecko",
                "updated_at" => "2026-06-23T19:44:13.178847947Z"
            ],
            "_meta" => [
                "fetched_at" => "2026-06-23T19:44:13.178847947Z",
                "stale" => false
            ]
        ];

        Http::fake([
            "{$this->baseUrl}/rates" => Http::response($mockPayload, 200)
        ]);

        $response = $this->client->getRates();

        $this->assertInstanceOf(RatesResponse::class, $response);
        $this->assertEquals('2026-06-23T19:44:13.178847947Z', $response->fetchedAt);
        $this->assertFalse($response->isStale);
        $this->assertEquals('go-service', $response->source);

        $btcRate = $response->get('BTC');
        $this->assertInstanceOf(CurrencyRate::class, $btcRate);
        $this->assertEquals('BTC', $btcRate->currency);
        $this->assertEquals(62337.09, $btcRate->usdRate);
        $this->assertEquals('binance', $btcRate->source);
        $this->assertEquals('2026-06-23T19:44:13.178847947Z', $btcRate->updatedAt);

        $this->assertTrue(Cache::has('go_rates:latest'));
        $cachedData = Cache::get('go_rates:latest');
        $this->assertEquals(1659.01, $cachedData['rates']['ETH']['usd_rate']);
    }


    public function test_currency_rate_value_object_converts_precision_correctly(): void
    {
        $rate = new CurrencyRate(
            currency: 'ETH',
            usdRate: 1659.01,
            source: 'binance',
            updatedAt: '2026-06-23T19:44:13Z'
        );

        $cryptoAmount = $rate->convertFromUsd(100.00);
        $this->assertSame('0.06027691', $cryptoAmount);

        $usdAmount = $rate->convertToUsd('0.06027691');
        $this->assertSame('99.99', $usdAmount);
    }


    public function test_throws_exception_when_json_is_invalid(): void
    {
        Http::fake([
            "{$this->baseUrl}/rates" => Http::response('invalid-plain-text', 200)
        ]);

        $this->expectException(RateUnavailableException::class);
        $this->expectExceptionMessage('Go rates service returned invalid JSON.');

        $this->client->getRates();
    }

    public function test_falls_back_to_cache_when_go_service_fails(): void
    {
        $cachedResponse = [
            'rates' => [
                'BTC' => ['currency' => 'BTC', 'usd_rate' => 60000.0, 'source' => 'binance', 'updated_at' => '2026-06-23T19:00:00Z'],
                'ETH' => ['currency' => 'ETH', 'usd_rate' => 3000.0, 'source' => 'binance', 'updated_at' => '2026-06-23T19:00:00Z'],
                'USDT' => ['currency' => 'USDT', 'usd_rate' => 1.0, 'source' => 'coingecko', 'updated_at' => '2026-06-23T19:00:00Z'],
            ],
            'fetched_at' => '2026-06-23T19:00:00Z',
            'is_stale' => false,
            'source' => 'go-service'
        ];
        Cache::put('go_rates:latest', $cachedResponse, 90);

        Http::fake([
            "{$this->baseUrl}/rates" => Http::response([], 500)
        ]);

        $response = $this->client->getRates();

        $this->assertInstanceOf(RatesResponse::class, $response);
        $this->assertTrue($response->isStale);
        $this->assertEquals('cache-fallback', $response->source);
        $this->assertEquals(60000.0, $response->get('BTC')->usdRate);
    }
}
