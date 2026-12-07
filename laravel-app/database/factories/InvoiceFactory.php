<?php

namespace Database\Factories;

use App\Modules\Invoices\Domain\Enums\InvoiceStatus;
use App\Modules\Invoices\Domain\Models\Invoice;
use App\Modules\Merchants\Domain\Models\Merchant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class InvoiceFactory extends Factory
{
    protected $model = Invoice::class;

    public function definition(): array
    {
        $currencies = ['BTC', 'ETH', 'USDT'];
        $currency = $this->faker->randomElement($currencies);
        $amountUsd = (float) $this->faker->randomFloat(2, 10, 10000);

        $rates = [
            'BTC' => 45000.00,
            'ETH' => 2500.00,
            'USDT' => 1.00,
        ];

        $rate = $rates[$currency];
        $amountCrypto = $amountUsd / $rate;

        return [
            'id' => (string) Str::uuid(),
            'merchant_id' => Merchant::factory(),
            'amount_usd' => $amountUsd,
            'amount_crypto' => $amountCrypto,
            'currency' => $currency,
            'rate_at_creation' => $rate,
            'rate_source' => 'go-service',
            'wallet_address' => '0x' . bin2hex(random_bytes(20)),
            'wallet_id' => null,
            'status' => InvoiceStatus::PENDING,
            'order_id' => 'ORDER-' . Str::random(10),
            'description' => $this->faker->sentence(),
            'redirect_url' => $this->faker->url(),
            'metadata' => [],
            'expires_at' => now()->addMinutes(30),
        ];
    }

    public function pending(): self
    {
        return $this->state(fn (array $attributes) => [
            'status' => InvoiceStatus::PENDING,
            'expires_at' => now()->addMinutes(30),
        ]);
    }

    public function confirming(): self
    {
        return $this->state(fn (array $attributes) => [
            'status' => InvoiceStatus::CONFIRMING,
            'expires_at' => now()->addMinutes(30),
        ]);
    }

    public function confirmed(): self
    {
        return $this->state(fn (array $attributes) => [
            'status' => InvoiceStatus::CONFIRMED,
            'expires_at' => now()->addMinutes(30),
        ]);
    }

    public function settled(): self
    {
        return $this->state(fn (array $attributes) => [
            'status' => InvoiceStatus::SETTLED,
            'expires_at' => now()->addMinutes(30),
        ]);
    }

    public function expired(): self
    {
        return $this->state(fn (array $attributes) => [
            'status' => InvoiceStatus::EXPIRED,
            'expires_at' => now()->subMinutes(1),
        ]);
    }

    public function failed(): self
    {
        return $this->state(fn (array $attributes) => [
            'status' => InvoiceStatus::FAILED,
            'expires_at' => now()->addMinutes(30),
        ]);
    }

    public function forMerchant(Merchant $merchant): self
    {
        return $this->state(fn (array $attributes) => [
            'merchant_id' => $merchant->id,
        ]);
    }
}


