<?php

declare(strict_types=1);

namespace Tests\Feature\Invoices;

use App\Modules\Invoices\Application\Jobs\CheckInvoicePaymentJob;
use App\Modules\Invoices\Application\Services\Blockchain\BlockchainStrategyFactory;
use App\Modules\Invoices\Application\Services\InvoiceService;
use App\Modules\Invoices\Domain\Enums\InvoiceStatus;
use App\Modules\Merchants\Domain\Models\Merchant;
use App\Modules\Rates\Domain\ValueObjects\CurrencyRate;
use App\Modules\Rates\Providers\RatesProvider;
use App\Modules\Wallets\Domain\Exceptions\WalletNotFoundException;
use App\Modules\Wallets\Domain\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DepositOwnershipTest extends TestCase
{
    use RefreshDatabase;

    public function test_two_issued_addresses_and_replayed_transfer_have_one_settlement(): void
    {
        $merchant = Merchant::factory()->create();
        $pool = ['currency' => 'ETH', 'network' => 'sepolia', 'merchant_id' => $merchant->id];
        Wallet::factory()->ethereum()->count(2)->create($pool);
        Wallet::factory()->create(array_merge($pool, ['merchant_id' => Merchant::factory()->create()->id]));
        $rate = new CurrencyRate('ETH', 1000, 'test', now()->toISOString());
        $this->mock(RatesProvider::class)->shouldReceive('getRate')->andReturn($rate);
        $service = app(InvoiceService::class);
        $data = ['currency' => 'ETH', 'amount_usd' => 100];
        $first = $service->createInvoice($data, $merchant->id);
        $second = $service->createInvoice($data, $merchant->id);
        $this->assertNotSame($first->wallet_id, $second->wallet_id);
        $this->assertNotSame($first->wallet_address, $second->wallet_address);

        $hash = '0x'.str_repeat('a', 64);
        Http::fake(function ($request) use ($hash) {
            if ($request['action'] === 'eth_blockNumber') {
                return Http::response(['result' => '0x64']);
            }

            $transfer = [
                'hash' => $hash, 'to' => $request['address'], 'from' => '0xsender',
                'blockNumber' => '80', 'value' => '100000000000000000',
                'txreceipt_status' => '1', 'timeStamp' => (string) now()->timestamp,
            ];
            $oldTransfer = array_merge($transfer, [
                'hash' => '0x'.str_repeat('b', 64),
                'timeStamp' => (string) now()->subHour()->timestamp,
            ]);

            return Http::response(['status' => '1', 'result' => [$oldTransfer, $transfer]]);
        });

        foreach ([$first, $second, $first] as $invoice) {
            (new CheckInvoicePaymentJob($invoice->id))->handle(app(BlockchainStrategyFactory::class));
        }

        $this->assertSame(InvoiceStatus::SETTLED, $first->refresh()->status);
        $this->assertSame(InvoiceStatus::PENDING, $second->refresh()->status);
        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseHas('payments', ['invoice_id' => $first->id, 'tx_hash' => $hash]);
        $this->expectException(WalletNotFoundException::class);
        $service->createInvoice($data, $merchant->id);
    }
}
