<?php

declare(strict_types=1);

namespace Tests\Feature\Payments\Listeners;

use App\Modules\Invoices\Domain\Events\BlockchainPaymentDetected;
use App\Modules\Invoices\Domain\Models\Invoice;
use App\Modules\Payments\Application\Listeners\RecordBlockchainPayment;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class RecordBlockchainPaymentLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_logs_information_on_successful_payment_record(): void
    {
        Log::spy();

        $invoice = Invoice::factory()->create();

        $event = new BlockchainPaymentDetected(
            invoiceId: (string)$invoice->id,
            txHash: '0xabc123...',
            fromAddress: '0xfrom...',
            toAddress: '0xto...',
            amountReceived: 0.05,
            confirmations: 1,
            currency: 'ETH',
            requiredConfirmations: 12
        );

        $listener = new RecordBlockchainPayment();
        $listener->handle($event);

        Log::shouldHaveReceived('info')
            ->withArgs(fn($message) => $message === 'Blockchain payment detected. Processing database record.')
            ->once();

        Log::shouldHaveReceived('info')
            ->withArgs(fn($message) => $message === 'New payment record successfully created.')
            ->once();
    }

    public function test_it_logs_critical_error_if_payment_recording_fails(): void
    {

        DB::statement('PRAGMA foreign_keys = ON;');

        Log::spy();

        $brokenEvent = new BlockchainPaymentDetected(
            invoiceId: 'non-existent-invoice-uuid',
            txHash: '0xbroken...',
            fromAddress: '0xfrom...',
            toAddress: '0xto...',
            amountReceived: 0.05,
            confirmations: 1,
            currency: 'ETH',
            requiredConfirmations: 12,
        );

        $listener = new RecordBlockchainPayment();

        try {
            $listener->handle($brokenEvent);

            $this->fail('expected \Illuminate\Database\QueryException was not thrown');
        } catch (QueryException $e) {

            Log::shouldHaveReceived('info')
                ->once()
                ->withArgs(fn($message) => str_contains($message, 'Blockchain payment detected'));

            Log::shouldHaveReceived('critical')
                ->once()
                ->withArgs(fn($message) => str_contains($message, 'CRITICAL: Failed to record blockchain payment'));
        }
    }
}
