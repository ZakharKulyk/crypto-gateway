<?php

namespace Database\Factories;

use App\Modules\Wallets\Domain\Models\Wallet;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class WalletFactory extends Factory
{
    protected $model = Wallet::class;

    public function definition(): array
    {
        $currencies = ['BTC', 'ETH', 'USDT'];
        $currency = $this->faker->randomElement($currencies);

        return [
            'id' => (string) Str::uuid(),
            'currency' => $currency,
            'address' => $this->generateAddress($currency),
            'network' => 'mainnet',
            'merchant_id' => null,
            'is_active' => true,
        ];
    }

    public function bitcoin(): self
    {
        return $this->state(fn (array $attributes) => [
            'currency' => 'BTC',
            'address' => $this->generateAddress('BTC'),
        ]);
    }

    public function ethereum(): self
    {
        return $this->state(fn (array $attributes) => [
            'currency' => 'ETH',
            'address' => $this->generateAddress('ETH'),
        ]);
    }

    public function usdt(): self
    {
        return $this->state(fn (array $attributes) => [
            'currency' => 'USDT',
            'address' => $this->generateAddress('USDT'),
        ]);
    }

    public function inactive(): self
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }

    private function generateAddress(string $currency): string
    {
        return match ($currency) {
            'BTC' => '1' . Str::random(33),
            'ETH', 'USDT' => '0x' . bin2hex(random_bytes(20)),
            default => '0x' . bin2hex(random_bytes(20)),
        };
    }
}


