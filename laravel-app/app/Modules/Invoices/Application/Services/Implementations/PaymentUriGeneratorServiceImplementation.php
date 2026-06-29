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

            // standart for EIP-681 for Ethereum Sepolia
            'ETH' => $this->handleEthereum($address, $amountString),

            //distinct USDT (EVM MetaMask or TRON)
            'USDT' => $this->handleUsdt($address, $amountString),

            default => throw new InvalidArgumentException("Unsupported currency: {$currency}"),
        };
    }


    /**
     * process USDT
     */
    private function handleUsdt(string $address, string $amount): string
    {
        // if address starts with 0x -  MetaMask (ERC-20 token)
        if (str_starts_with($address, '0x')) {
            return $this->handleUsdtErc20($address, $amount);
        }

        // if аddress starts with T - TRON (TRC-20 token)
        if (str_starts_with($address, 'T')) {
            return $this->handleUsdtTrc20($address, $amount);
        }

        throw new InvalidArgumentException("Invalid wallet address format for USDT: {$address}");
    }

    /**
     * USDT ERC-20 (MetaMask) standart EIP-681
     * format: ethereum:contractAdress/transfer?address=receiver&uint256=sum
     */
    private function handleUsdtErc20(string $address, string $amount): string
    {
        $chainId = config('gateway.eth_chain_id', '11155111');

        $usdtContract = config('gateway.usdt_contract_address', '0xaA8E23Fb1079EA71e0a56F48a2aA51851D8433D0');

        $amountInSubunits = bcmul($amount, '1000000', 0);

        return "ethereum:{$usdtContract}@{$chainId}/transfer?address={$address}&uint256={$amountInSubunits}";
    }

    /**
     * USDT TRC-20 (TronLink, Trust Wallet for TRON)
     */
    private function handleUsdtTrc20(string $address, string $amount): string
    {
        $usdtTronContract = config('services.tron.usdt_contract');

        if (!$usdtTronContract) {
            throw new InvalidArgumentException(
                'services.tron.usdt_contract is not configured; cannot generate a USDT TRC-20 payment URI.'
            );
        }

        return "tron:{$address}?amount={$amount}&token={$usdtTronContract}";
    }

    private function handleEthereum(string $address, string $amount): string
    {
        // 11155111 - Chain ID for Sepolia.
        $chainId = config('gateway.eth_chain_id', '11155111');

        // convert ETH в Wei
        $amountInWei = bcmul($amount, '1000000000000000000', 0);

        return "ethereum:{$address}@{$chainId}?value={$amountInWei}";
    }
}
