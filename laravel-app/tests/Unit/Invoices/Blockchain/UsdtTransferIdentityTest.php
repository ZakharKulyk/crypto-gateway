<?php

declare(strict_types=1);

namespace Tests\Unit\Invoices\Blockchain;

use App\Modules\Invoices\Application\Services\Blockchain\TronScannerInterface;
use App\Modules\Invoices\Application\Services\Blockchain\UsdtTrc20BlockchainStrategy;
use App\Modules\Invoices\Domain\Models\Invoice;
use Tests\TestCase;

class UsdtTransferIdentityTest extends TestCase
{
    public function test_only_identified_transfers_since_issuance_are_returned(): void
    {
        $invoice = new Invoice(['amount_crypto' => '1', 'wallet_address' => 'recipient']);
        $invoice->created_at = now()->startOfSecond();
        $transfer = [
            'transaction_id' => str_repeat('a', 64), 'to' => 'recipient', 'value' => '1000000',
            'token_info' => ['address' => 'contract'], 'block_timestamp' => now()->timestamp * 1000,
        ];
        $scanner = $this->mock(TronScannerInterface::class);
        $scanner->shouldReceive('getCurrentBlockNumber')->andReturn(100);
        $scanner->shouldReceive('getIncomingTrc20Transfers')->andReturn([
            $transfer,
            array_merge($transfer, ['event_index' => 0, 'block_timestamp' => $invoice->created_at->timestamp * 1000 - 1]),
            array_merge($transfer, ['event_index' => 1]),
            array_merge($transfer, ['event_index' => '02']),
        ]);
        $scanner->shouldReceive('getTransactionInfo')->twice()->andReturn(['success' => true, 'block_number' => 50]);
        $strategy = new UsdtTrc20BlockchainStrategy($scanner, 'contract');

        $this->assertSame(['1', '2'], array_column($strategy->fetchIncomingPayments($invoice), 'event_index'));
    }
}
