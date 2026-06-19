<?php

declare(strict_types=1);


namespace Invoices\Blockchain;

use App\Modules\Invoices\Application\Services\Blockchain\EthereumBlockchainStrategy;
use App\Modules\Invoices\Application\Services\Blockchain\EthereumScannerInterface;
use App\Modules\Invoices\Domain\Models\Invoice;
use Mockery;
use Tests\TestCase;

class EtheriumBlockchainStrategyTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_it_successfully_matches_valid_transactions_within_threshold(): void
    {
        $scannerMock = Mockery::mock(EthereumScannerInterface::class);

        $invoice = new Invoice();
        $invoice->wallet_address = '0xGatewayAddress';
        $invoice->amount_crypto = '1.00000000'; //1 ETH

        $scannerMock->shouldReceive('getCurrentBlockNumber')
            ->once()
            ->andReturn(100);

        $scannerMock->shouldReceive('getIncomingTransactions')
            ->with('0xGatewayAddress')
            ->once()
            ->andReturn([
                [
                    'hash' => '0xValidTx',
                    'from' => '0xUserAddress',
                    'to' => '0xGatewayAddress',
                    'value' => '1000500000000000000', // 1.0005 ETH (in range of +0.05% from expected sum)
                    'blockNumber' => '90',
                ],
                [
                    'hash' => '0xInvalidTx',
                    'from' => '0xUserAddress',
                    'to' => '0xGatewayAddress',
                    'value' => '500000000000000000',
                    'blockNumber' => '90',
                ]
            ]);

        $strategy = new EthereumBlockchainStrategy($scannerMock);


        $results = $strategy->fetchIncomingPayments($invoice);


        $this->assertCount(1, $results);
        $this->assertEquals('0xValidTx', $results[0]['tx_hash']);
        $this->assertEquals(1.0005, $results[0]['amount_received']);
        $this->assertEquals(10, $results[0]['confirmations']);
    }
}
