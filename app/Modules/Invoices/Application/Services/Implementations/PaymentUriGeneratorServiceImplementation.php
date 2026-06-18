<?php

declare(strict_types=1);

namespace App\Modules\Invoices\Application\Services\Implementations;

use App\Modules\Invoices\Application\Services\PaymentUriGeneratorService;
use InvalidArgumentException;

class PaymentUriGeneratorServiceImplementation implements PaymentUriGeneratorService
{
    /**
     * Generates standardized payment URIs for supported cryptocurrencies (BTC, ETH, USDT)
     * that can be embedded in QR codes.
     *
     * @param string $currency (BTC, ETH, USDT)
     * @param string $address receiver address
     * @param float|string $amount amount to be paid (can be float or string to preserve precision, e.g., "0.0001")
     * @return string standardized payment URI that can be used in QR codes
     */
    public function generate(string $currency, string $address, float|string $amount): string
    {
        $currency = strtoupper(trim($currency));

        $amountString = is_float($amount)
            ? rtrim(rtrim(sprintf('%.8f', $amount), '0'), '.')
            : $amount;

        return match ($currency) {
            'BTC' => "bitcoin:{$address}?amount={$amountString}",

            'ETH' => "ethereum:{$address}?amount={$amountString}",

            'USDT' => $this->handleUsdt($address, $amountString),

            default => throw new InvalidArgumentException("Unsupported currency: {$currency}"),
        };
    }


    private function handleUsdt(string $address, string $amount): string
    {
        $usdtTronContract = 'TR7NHqjeKQxGTCi8q8ZY4pL8otSzgjLj6t';
        return "tron:{$address}?amount={$amount}&token={$usdtTronContract}";
    }
}
