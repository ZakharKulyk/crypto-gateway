<?php

declare(strict_types=1);

namespace App\Modules\Rates\Domain\ValueObjects;

use DateTimeImmutable;

final readonly class CurrencyRate
{
    public function __construct(
        public string $currency,
        public float  $usdRate,
        public string $source, // binance, coingecko, etc.
        public string $updatedAt, // ISO 8601 format
    )
    {
    }


    /**
     * Converting USD into crypto.
     *
     *  bcdiv is the key for precision. For example
     * $100 / 3200 ETH = '0.03125000' but not '0.031249999..'
     *
     * @param float|string $amountUsd
     * @param int $precision digits after coma (8 for crypto)
     * @return string
     */
    public function convertFromUsd(float|string $amountUsd, int $precision = 8): string
    {
        return bcdiv((string)$amountUsd, (string)$this->usdRate, $precision);
    }

    /**
     *
     ** 0.03125 BTC * 65000 = '2031.25000000' USD
     */
    public function convertToUsd(float|string $amountCrypto, int $precision = 2): string
    {
        return bcmul((string)$amountCrypto, (string)$this->usdRate, $precision);
    }


    public function ageInSeconds(): int
    {
        try {
            $updated = new DateTimeImmutable($this->updatedAt);
            return time() - $updated->getTimestamp();
        } catch (\Throwable) {
            return PHP_INT_MAX;
        }
    }

    public function isStale(int $maxAgeSeconds = 60): bool
    {
        return $this->ageInSeconds() > $maxAgeSeconds;
    }

    public function toArray(): array
    {
        return [
            'currency' => $this->currency,
            'usd_rate' => $this->usdRate,
            'source' => $this->source,
            'updated_at' => $this->updatedAt,
        ];
    }

    public static function fromArray(array $data): self
    {
        return new self(
            currency: $data['currency'],
            usdRate: (float)$data['usd_rate'],
            source: $data['source'],
            updatedAt: $data['updated_at'],
        );
    }


}
