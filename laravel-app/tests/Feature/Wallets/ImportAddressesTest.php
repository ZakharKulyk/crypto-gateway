<?php

declare(strict_types=1);

namespace Tests\Feature\Wallets;

use App\Modules\Merchants\Domain\Models\Merchant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ImportAddressesTest extends TestCase
{
    use RefreshDatabase;

    public function test_reimport_is_idempotent_and_invalid_or_conflicting_batches_roll_back(): void
    {
        $owner = Merchant::factory()->create();
        $other = Merchant::factory()->create();
        $address = '0x'.str_repeat('a', 40);
        $newAddress = '0x'.str_repeat('b', 40);
        $file = tempnam(sys_get_temp_dir(), 'address-pool');
        try {
            $args = ['merchant-id' => $owner->id, 'currency' => 'ETH', 'file' => $file];
            file_put_contents($file, $address);
            $this->artisan('wallets:import-addresses', $args)->assertSuccessful();
            file_put_contents($file, strtoupper($address));
            $this->artisan('wallets:import-addresses', $args)->assertSuccessful();

            file_put_contents($file, "$newAddress\ninvalid");
            $this->artisan('wallets:import-addresses', $args)->assertFailed();
            file_put_contents($file, "$newAddress\n$address");
            $this->artisan('wallets:import-addresses', array_merge($args, ['merchant-id' => $other->id]))->assertFailed();
            $this->artisan('wallets:import-addresses', array_merge($args, ['currency' => 'DOGE']))->assertFailed();
            $this->artisan('wallets:import-addresses', array_merge($args, ['merchant-id' => 'missing']))->assertFailed();
            $this->assertDatabaseCount('wallets', 1);
            $this->assertDatabaseHas('wallets', [
                'merchant_id' => $owner->id, 'address' => $address, 'network' => 'sepolia',
            ]);
        } finally {
            unlink($file);
        }
    }
}
