<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Modules\Invoices\Domain\Enums\InvoiceStatus;
use App\Modules\Merchants\Domain\Models\Merchant;
use App\Modules\Invoices\Domain\Models\Invoice;
use App\Modules\Payments\Domain\Models\Payment;
use App\Modules\Wallets\Domain\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_creates_expected_dataset(): void
    {
        Artisan::call('db:seed');

        $this->assertSame(1, Merchant::query()->count());
        $this->assertSame(3, Wallet::query()->count());
        $this->assertSame(6, Invoice::query()->count());
        $this->assertSame(3, Payment::query()->count());

        $merchant = Merchant::query()->first();

        $this->assertNotNull($merchant);
        $this->assertTrue($merchant->isActive());

        $this->assertSame(1, Invoice::query()->where('status', InvoiceStatus::PENDING->value)->count());
        $this->assertSame(1, Invoice::query()->where('status', InvoiceStatus::CONFIRMING->value)->count());
        $this->assertSame(1, Invoice::query()->where('status', InvoiceStatus::CONFIRMED->value)->count());
        $this->assertSame(1, Invoice::query()->where('status', InvoiceStatus::SETTLED->value)->count());
        $this->assertSame(1, Invoice::query()->where('status', InvoiceStatus::EXPIRED->value)->count());

        $this->assertSame(0, \App\Modules\Users\Domain\Models\User::query()->count());
    }
}



