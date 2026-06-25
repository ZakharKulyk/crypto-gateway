<?php

declare(strict_types=1);

namespace App\Modules\Invoices\Application\Services\Blockchain;

use App\Modules\Invoices\Infrastructure\Clients\TronGridUsdtClient;
use InvalidArgumentException;

class BlockchainStrategyFactory
{
    public function __construct(
        private EthereumBlockchainStrategy  $ethereumStrategy,
        private BitcoinBlockchainStrategy   $bitcoinStrategy,
        private UsdtTrc20BlockchainStrategy $tronUsdtStrategy
    )
    {
    }

    public function make(string $currency): BlockchainStrategyInterface
    {
        return match (strtoupper($currency)) {
            'ETH' => $this->ethereumStrategy,
            'BTC' => $this->bitcoinStrategy,
            'USDT' => $this->tronUsdtStrategy,
            default => throw new InvalidArgumentException("Unsupported blockchain strategy for currency: {$currency}"),
        };
    }
}
