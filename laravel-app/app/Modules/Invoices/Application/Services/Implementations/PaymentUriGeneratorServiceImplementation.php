<?php

declare(strict_types=1);

namespace App\Modules\Invoices\Application\Services\Implementations;

use App\Modules\Invoices\Application\Services\PaymentUriGeneratorService;
use App\Modules\Wallets\Domain\DepositNetwork;
use InvalidArgumentException;

class PaymentUriGeneratorServiceImplementation implements PaymentUriGeneratorService
{
    private const WEI_PER_ETH = '1000000000000000000';
    private const USDT_UNITS_PER_TOKEN = '1000000';

    public function generate(string $currency, string $address, float|string $amount): string
    {
        $currency = strtoupper(trim($currency));

        $amountString = is_float($amount)
            ? rtrim(rtrim(sprintf('%.8f', $amount), '0'), '.')
            : $amount;

        return match ($currency) {
            'BTC' => "bitcoin:{$address}?amount={$amountString}",

            'ETH' => $this->handleEthereum($address, $amountString),

            'USDT' => $this->handleUsdt($address, $amountString),

            default => throw new InvalidArgumentException("Unsupported currency: {$currency}"),
        };
    }


    private function handleUsdt(string $address, string $amount): string
    {
        if (str_starts_with($address, '0x')) {
            return $this->handleUsdtErc20($address, $amount);
        }

        if (str_starts_with($address, 'T')) {
            return $this->handleUsdtTrc20($address, $amount);
        }

        throw new InvalidArgumentException("Invalid wallet address format for USDT: {$address}");
    }

    /** Encode an ERC-20 transfer using EIP-681. */
    private function handleUsdtErc20(string $address, string $amount): string
    {
        $chainId = DepositNetwork::ethereumChainId();
        $chain = DepositNetwork::forCurrency('ETH');
        $usdtContract = config('gateway.networks.ethereum.usdt_contract')
            ?: config("gateway.networks.ethereum.default_usdt_contracts.{$chain}");

        if (!$usdtContract) {
            throw new InvalidArgumentException(
                'ETH_USDT_CONTRACT_ADDRESS is required to generate a USDT ERC-20 payment URI on this chain.'
            );
        }

        $amountInSubunits = bcmul($amount, self::USDT_UNITS_PER_TOKEN, 0);

        return "ethereum:{$usdtContract}@{$chainId}/transfer?address={$address}&uint256={$amountInSubunits}";
    }

    private function handleUsdtTrc20(string $address, string $amount): string
    {
        $usdtTronContract = config('gateway.networks.tron.usdt_contract');

        if (!$usdtTronContract) {
            throw new InvalidArgumentException(
                'TRON_USDT_CONTRACT_ADDRESS is required to generate a USDT TRC-20 payment URI.'
            );
        }

        return "tron:{$address}?amount={$amount}&token={$usdtTronContract}";
    }

    private function handleEthereum(string $address, string $amount): string
    {
        $chainId = DepositNetwork::ethereumChainId();
        $amountInWei = bcmul($amount, self::WEI_PER_ETH, 0);

        return "ethereum:{$address}@{$chainId}?value={$amountInWei}";
    }
}
