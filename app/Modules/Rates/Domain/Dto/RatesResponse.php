<?php

declare(strict_types=1);


namespace App\Modules\Rates\Domain\Dto;

use App\Modules\Rates\Domain\Exceptions\RateUnavailableException;
use App\Modules\Rates\Domain\ValueObjects\CurrencyRate;


/**
 * DTO - response  of Go service with all rates.
 *
 */
final readonly class RatesResponse
{
    /**
     * @param array<string, CurrencyRate> $rates key -code of crypto (BTC, ETH, USDT)
     * @param string $fetchedAt when were fetched
     * @param bool $isStale true = should take from cache, false = fresh data from go-service
     * @param string $source go-service | cache-fallback
     */
    public function __construct(
        private array $rates,
        public string $fetchedAt,
        public bool   $isStale,
        public string $source,
    )
    {
    }

    /**
     * get rate for currency.
     *
     * @throws RateUnavailableException  if no currency in response
     */
    public function get(string $currency): CurrencyRate
    {
        $currency = strtoupper($currency);

        if (!isset($this->rates[$currency])) {
            throw new RateUnavailableException(
                "Rate for [{$currency}] is not available in the current response."
            );
        }

        return $this->rates[$currency];
    }

    public function has(string $currency): bool
    {
        return isset($this->rates[strtoupper($currency)]);
    }


    public function availableCurrencies(): array
    {
        return array_keys($this->rates);
    }

    public function toSimpleArray(): array
    {
        $result = [];
        foreach ($this->rates as $currency => $rate) {
            $result[$currency] = $rate->usdRate;
        }
        return $result;
    }

    /**
     * serialization for redis cache or other storage.
     */
    public function toArray(): array
    {
        $rates = [];
        foreach ($this->rates as $currency => $rate) {
            $rates[$currency] = $rate->toArray();
        }

        return [
            'rates' => $rates,
            'fetched_at' => $this->fetchedAt,
            'is_stale' => $this->isStale,
            'source' => $this->source,
        ];
    }
}
