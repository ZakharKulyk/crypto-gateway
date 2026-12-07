<?php

declare(strict_types=1);

namespace App\Modules\Wallets\Domain;

use InvalidArgumentException;

final class DepositNetwork
{
    private const ETHEREUM_CHAIN_IDS = [
        'mainnet' => 1,
        'sepolia' => 11155111,
        'holesky' => 17000,
    ];

    public static function forCurrency(string $currency): string
    {
        return match ($currency) {
            'BTC' => self::configured('gateway.networks.bitcoin.chain', ['mainnet', 'testnet', 'testnet4']),
            'ETH' => self::ethereumChainName(),
            'USDT' => self::configured('gateway.networks.tron.chain', ['mainnet', 'nile', 'shasta']),
            default => throw new InvalidArgumentException("Unsupported currency [$currency]."),
        };
    }

    public static function ethereumChainId(): int
    {
        $chain = strtolower((string) config('gateway.networks.ethereum.chain'));

        if (isset(self::ETHEREUM_CHAIN_IDS[$chain])) {
            return self::ETHEREUM_CHAIN_IDS[$chain];
        }

        if (ctype_digit($chain) && (int) $chain > 0) {
            return (int) $chain;
        }

        throw new InvalidArgumentException("Unsupported Ethereum network [$chain].");
    }

    private static function ethereumChainName(): string
    {
        $chainId = self::ethereumChainId();
        $name = array_search($chainId, self::ETHEREUM_CHAIN_IDS, true);

        return $name === false ? (string) $chainId : $name;
    }

    /** @param list<string> $supported */
    private static function configured(string $key, array $supported): string
    {
        $network = strtolower((string) config($key));

        if (!in_array($network, $supported, true)) {
            throw new InvalidArgumentException("Unsupported network [$network].");
        }

        return $network;
    }
}
