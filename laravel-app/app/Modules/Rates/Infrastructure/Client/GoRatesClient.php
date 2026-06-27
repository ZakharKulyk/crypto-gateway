<?php

declare(strict_types=1);

namespace App\Modules\Rates\Infrastructure\Client;

use App\Modules\Rates\Domain\Dto\RatesResponse;
use App\Modules\Rates\Domain\Exceptions\RateUnavailableException;
use App\Modules\Rates\Domain\ValueObjects\CurrencyRate;
use App\Modules\Rates\Providers\RatesProvider;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class GoRatesClient implements RatesProvider
{
    private const CACHE_KEY = 'go_rates:latest'; // cache key
    private const CACHE_TTL = 90; // seconds
    private const TIMEOUT = 3; // seconds
    private const RETRY_TIMES = 2;// times
    private const RETRY_SLEEP = 200; // milliseconds

    private const SUPPORTED_CURRENCIES = ['BTC', 'ETH', 'USDT'];

    private string $baseUrl;

    public function __construct(string $baseUrl)
    {
        $this->baseUrl = rtrim($baseUrl, '/');
    }

    public function getRates(): RatesResponse
    {
        $response = $this->fetchFromService();

        if ($response !== null) {
            $rates = $this->parseResponse($response);

            $this->cacheRates($rates);
            return $rates;
        }

        return $this->getFromCache();
    }

    public function getRate(string $currency): CurrencyRate
    {
        $currency = strtoupper($currency);
        $this->assertSupportedCurrency($currency);

        return $this->getRates()->get($currency);
    }


    public function flushCache(): void
    {
        Cache::forget(self::CACHE_KEY);

    }

    public function isHealthy(): bool
    {
        try {
            return Http::timeout(2)->get("{$this->baseUrl}/health")->successful();
        } catch (\Throwable) {
            return false;
        }
    }

    private function fetchFromService(): ?Response
    {
        try {
            $response = Http::timeout(self::TIMEOUT)
                ->retry(self::RETRY_TIMES, self::RETRY_SLEEP, throw: false)
                ->get("{$this->baseUrl}/rates");

            if ($response->successful()) {
                return $response;
            }

            Log::warning('GoRatesClient: non-2xx from Go service', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return null;

        } catch (ConnectionException $e) {
            Log::error('GoRatesClient: connection failed', [
                'url' => "{$this->baseUrl}/rates",
                'error' => $e->getMessage(),
            ]);
            return null;

        } catch (Throwable $e) {
            Log::error('GoRatesClient: unexpected error', [
                'error' => $e->getMessage(),
                'class' => $e::class,
            ]);
            return null;
        }
    }


    /**
     * {
     *    "BTC":  { "usd": 65000.0, "source": "binance",   "updated_at": "..." },
     *    "ETH":  { "usd": 3200.0,  "source": "binance",   "updated_at": "..." },
     *    "USDT": { "usd": 1.0,     "source": "coingecko", "updated_at": "..." },
     *    "_meta": { "fetched_at": "...", "stale": false }
     *  }
     *
     */
    private function parseResponse(Response $response): RatesResponse
    {
        $data = $response->json();

        if (!is_array($data)) {
            throw new RateUnavailableException('Go rates service returned invalid JSON.');
        }

        $rates = [];

        foreach (self::SUPPORTED_CURRENCIES as $currency) {
            if (!isset($data[$currency])) {
                Log::warning("GoRatesClient: missing [{$currency}] in response");
                continue;
            }

            $entry = $data[$currency];
            $usdRate = (float)($entry['usd'] ?? 0);

            if (!is_numeric($entry['usd'] ?? null) || $usdRate <= 0) {
                Log::warning("GoRatesClient: invalid rate for [{$currency}]", ['entry' => $entry]);
                continue;
            }

            $rates[$currency] = new CurrencyRate(
                currency: $currency,
                usdRate: $usdRate,
                source: $entry['source'] ?? 'unknown',
                updatedAt: $entry['updated_at'] ?? now()->toISOString(),
            );
        }

        if (empty($rates)) {
            throw new RateUnavailableException('Go rates service returned no valid rates.');
        }

        $meta = $data['_meta'] ?? [];

        return new RatesResponse(
            rates: $rates,
            fetchedAt: $meta['fetched_at'] ?? now()->toISOString(),
            isStale: (bool)($meta['stale'] ?? false),
            source: 'go-service',
        );
    }

    private function cacheRates(RatesResponse $rates): void
    {
        try {
            $data = $rates->toArray();
            Log::info('Storing cache', ['key' => self::CACHE_KEY, 'data' => $data]);
            Cache::put(self::CACHE_KEY, $data, self::CACHE_TTL);
            Log::info('Cache stored successfully');
        } catch (Throwable $e) {
            Log::warning('Failed to cache rates', ['error' => $e->getMessage()]);
        }
    }

    private function getFromCache(): RatesResponse
    {
        try {
            $cached = Cache::get(self::CACHE_KEY);
        } catch (Throwable $e) {
            Log::error('GoRatesClient: Redis unavailable', ['error' => $e->getMessage()]);
            throw new RateUnavailableException(
                'Go rates service is unavailable and Redis cache is unreachable.'
            );
        }

        if ($cached === null) {
            throw new RateUnavailableException(
                'Go rates service is unavailable and no cached rates exist.'
            );
        }

        Log::info('GoRatesClient: using cached rates as fallback', [
            'cached_at' => $cached['fetched_at'] ?? 'unknown',
        ]);

        $rates = [];
        foreach ($cached['rates'] ?? [] as $currency => $rateData) {
            $rates[$currency] = CurrencyRate::fromArray($rateData);
        }

        return new RatesResponse(
            rates: $rates,
            fetchedAt: $cached['fetched_at'] ?? now()->toISOString(),
            isStale: true,            // mark as stale since it's from cache
            source: 'cache-fallback',
        );
    }


    private function assertSupportedCurrency(string $currency): void
    {
        if (!in_array($currency, self::SUPPORTED_CURRENCIES, true)) {
            throw new RateUnavailableException(
                "Currency [{$currency}] is not supported. Supported: "
                . implode(', ', self::SUPPORTED_CURRENCIES)
            );
        }
    }

}
