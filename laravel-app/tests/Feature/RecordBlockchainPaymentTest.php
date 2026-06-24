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

    // Очищает БД перед каждым тестом

    public function test_it_correctly_sets_confirmed_at_on_sufficient_confirmations(): void
    {
        // --- ДАННЫЕ ДЛЯ ТЕСТА ---
        $invoiceId = (string)Invoice::factory()->create()->id;
        $txHash = '0x231a8b3f61c269b8cfd4c6ecdb9df26ffc7e47fd4080facfc16f6fd132acda39';
        $requiredConfirmations = 12;

        $listener = new RecordBlockchainPayment();

        // ==========================================
        // КРУГ 1: 6 подтверждений (меньше 12)
        // ==========================================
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

        // Проверяем, что в БД создалась запись, но confirmed_at равен null
        $paymentAfterRound1 = Payment::where('tx_hash', $txHash)->first();
        $this->assertNotNull($paymentAfterRound1, 'Платеж не создался на 1 круге');
        $this->assertEquals(6, $paymentAfterRound1->confirmations);
        $this->assertNull($paymentAfterRound1->confirmed_at, 'confirmed_at должен быть null при 6 подтверждениях');


        // ==========================================
        // КРУГ 2: 10 подтверждений (меньше 12)
        // ==========================================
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

        // Проверяем обновление подтверждений
        $paymentAfterRound2 = Payment::where('tx_hash', $txHash)->first();
        $this->assertEquals(10, $paymentAfterRound2->confirmations);
        $this->assertNull($paymentAfterRound2->confirmed_at, 'confirmed_at всё еще должен быть null при 10 подтверждениях');


        // ==========================================
        // КРУГ 3: 16 подтверждений (больше или равно 12)
        // ==========================================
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

        // Финальная проверка: подтягиваем свежие данные из базы
        $paymentAfterRound3 = Payment::where('tx_hash', $txHash)->first();

        $this->assertEquals(16, $paymentAfterRound3->confirmations);

        // КРИТИЧЕСКАЯ ПРОВЕРКА: дата должна зафиксироваться!
        $this->assertNotNull(
            $paymentAfterRound3->confirmed_at,
            'БАГ: confirmed_at остался NULL в базе данных, даже при 16 подтверждениях!'
        );
    }
}
