<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Modules\Invoices\Domain\Events\BlockchainPaymentDetected;
use App\Modules\Invoices\Domain\Models\Invoice;
use App\Modules\Payments\Application\Listeners\RecordBlockchainPayment;
use App\Modules\Payments\Domain\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecordBlockchainPaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_distinct_btc_destinations_in_one_transaction_keep_both_payments(): void
    {
        $listener = new RecordBlockchainPayment();
        $invoices = Invoice::factory()->count(2)->create(['currency' => 'BTC']);
        $hash = str_repeat('b', 64);
        foreach ($invoices as $invoice) {
            $event = new BlockchainPaymentDetected(
                $invoice->id, $hash, 'sender', $invoice->wallet_address, 0.1, 3, 'BTC', 3
            );
            $listener->handle($event);
            $listener->handle($event);
            $this->assertDatabaseHas('payments', ['invoice_id' => $invoice->id, 'tx_hash' => $hash]);
        }
        $this->assertDatabaseCount('payments', 2);
    }

    public function test_it_correctly_sets_confirmed_at_on_sufficient_confirmations(): void
    {
        $invoiceId = (string)Invoice::factory()->create()->id;
        $txHash = '0x231a8b3f61c269b8cfd4c6ecdb9df26ffc7e47fd4080facfc16f6fd132acda39';
        $requiredConfirmations = 12;

        $listener = new RecordBlockchainPayment();

        $eventRound1 = new BlockchainPaymentDetected(
            invoiceId: $invoiceId,
            txHash: $txHash,
            fromAddress: '0xFromAddress...',
            toAddress: '0xToAddress...',
            amountReceived: 0.00094254,
            confirmations: 6,
            currency: 'ETH',
            requiredConfirmations: $requiredConfirmations
        );

        $listener->handle($eventRound1);

        $paymentAfterRound1 = Payment::where('tx_hash', $txHash)->first();
        $this->assertNotNull($paymentAfterRound1);
        $this->assertEquals(6, $paymentAfterRound1->confirmations);
        $this->assertNull($paymentAfterRound1->confirmed_at);

        $eventRound2 = new BlockchainPaymentDetected(
            invoiceId: $invoiceId,
            txHash: $txHash,
            fromAddress: '0xFromAddress...',
            toAddress: '0xToAddress...',
            amountReceived: 0.00094254,
            confirmations: 10,
            currency: 'ETH',
            requiredConfirmations: $requiredConfirmations
        );

        $listener->handle($eventRound2);

        $paymentAfterRound2 = Payment::where('tx_hash', $txHash)->first();
        $this->assertEquals(10, $paymentAfterRound2->confirmations);
        $this->assertNull($paymentAfterRound2->confirmed_at);

        $eventRound3 = new BlockchainPaymentDetected(
            invoiceId: $invoiceId,
            txHash: $txHash,
            fromAddress: '0xFromAddress...',
            toAddress: '0xToAddress...',
            amountReceived: 0.00094254,
            confirmations: 16,
            currency: 'ETH',
            requiredConfirmations: $requiredConfirmations
        );

        $listener->handle($eventRound3);

        $paymentAfterRound3 = Payment::where('tx_hash', $txHash)->first();

        $this->assertEquals(16, $paymentAfterRound3->confirmations);

        $this->assertNotNull($paymentAfterRound3->confirmed_at);
    }
}
