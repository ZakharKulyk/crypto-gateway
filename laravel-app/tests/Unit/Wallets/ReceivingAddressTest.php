<?php

declare(strict_types=1);

namespace Tests\Unit\Wallets;

use App\Modules\Wallets\Domain\ReceivingAddress;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ReceivingAddressTest extends TestCase
{
    public static function addresses(): array
    {
        return [
            ['BTC', 'mainnet', '1A1zP1eP5QGefi2DMPTfTL5SLmv7DivfNa', true],
            ['BTC', 'testnet4', '1A1zP1eP5QGefi2DMPTfTL5SLmv7DivfNa', false],
            ['BTC', 'mainnet', '1A1zP1eP5QGefi2DMPTfTL5SLmv7DivfNb', false],
            ['BTC', 'testnet4', 'tb1qsqjm7mn4pg2lmkyrrlx8h3wkpk5hcv4jpmxnep', true],
            ['BTC', 'testnet4', 'tb1qsqjm7mn4pg2lmkyrrlx8h3wkpk5hcv4jpmxneq', false],
            ['USDT', 'nile', 'TXYZopYRdj2D9XRtbG411XZZ3kM5VkAeBf', true],
            ['USDT', 'nile', 'TXYZopYRdj2D9XRtbG411XZZ3kM5VkAeBg', false],
            ['ETH', 'sepolia', '0x1234', false],
        ];
    }

    #[DataProvider('addresses')]
    public function test_network_address_format(string $currency, string $network, string $address, bool $valid): void
    {
        if (!$valid) {
            $this->expectException(InvalidArgumentException::class);
        }
        $this->assertSame($address, ReceivingAddress::normalize($currency, $network, $address));
    }
}
