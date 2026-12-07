<?php

namespace Database\Factories;

use App\Modules\Invoices\Domain\Models\Invoice;
use App\Modules\Payments\Domain\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    public function definition(): array
    {
        $networks = ['bitcoin', 'ethereum', 'tron'];
        $network = $this->faker->randomElement($networks);

        $confirmationsRequired = match ($network) {
            'bitcoin' => $this->faker->randomElement([1, 3, 6]),
            'ethereum' => 12,
            'tron' => 19,
        };

        return [
            'id' => Str::uuid(),
            'invoice_id' => Invoice::factory(),
            'tx_hash' => '0x' . Str::random(64),
            'from_address' => '0x' . bin2hex(random_bytes(20)),
            'to_address' => '0x' . bin2hex(random_bytes(20)),
            'amount_received' => $this->faker->randomFloat(8, 0.00000001, 5),
            'network' => $network,
            'chain' => 'mainnet',
            'transfer_index' => '0',
            'confirmations' => 0,
            'confirmations_required' => $confirmationsRequired,
            'block_number' => $this->faker->randomNumber(7),
            'detected_at' => now(),
            'confirmed_at' => null,
        ];
    }

    public function confirmed(): self
    {
        return $this->state(fn (array $attributes) => [
            'confirmations' => $attributes['confirmations_required'],
            'confirmed_at' => now(),
        ]);
    }

    public function partiallyConfirmed(): self
    {
        return $this->state(fn (array $attributes) => [
            'confirmations' => (int) floor($attributes['confirmations_required'] / 2),
            'confirmed_at' => null,
        ]);
    }

    public function forInvoice(Invoice $invoice): self
    {
        return $this->state(fn (array $attributes) => [
            'invoice_id' => $invoice->id,
            'to_address' => $invoice->wallet_address,
            'amount_received' => $invoice->amount_crypto,
        ]);
    }
}
