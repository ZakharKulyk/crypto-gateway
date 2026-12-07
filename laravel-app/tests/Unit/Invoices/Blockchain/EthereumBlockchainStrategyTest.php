<?php

declare(strict_types=1);


namespace Tests\Unit\Invoices\Blockchain;

use App\Modules\Invoices\Application\Services\Blockchain\EthereumBlockchainStrategy;
use App\Modules\Invoices\Application\Services\Blockchain\EthereumScannerInterface;
use App\Modules\Invoices\Domain\Models\Invoice;
use Mockery;
use Tests\TestCase;

class EthereumBlockchainStrategyTest extends TestCase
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
                    'hash' => '0x'.str_repeat('a', 64),
                    'from' => '0xUserAddress',
                    'to' => '0xGatewayAddress',
                    'value' => '1000500000000000000', // 1.0005 ETH (in range of +0.05% from expected sum)
                    'blockNumber' => '90',
                ],
                [
                    'hash' => '0x'.str_repeat('b', 64),
                    'from' => '0xUserAddress',
                    'to' => '0xGatewayAddress',
                    'value' => '500000000000000000',
                    'blockNumber' => '90',
                ]
            ]);

        $strategy = new EthereumBlockchainStrategy($scannerMock);


        $results = $strategy->fetchIncomingPayments($invoice);


        $this->assertCount(1, $results);
        $this->assertEquals('0x'.str_repeat('a', 64), $results[0]['tx_hash']);
        $this->assertEquals(1.0005, $results[0]['amount_received']);
        $this->assertEquals(11, $results[0]['confirmations']);
    }


    public function test_it_ignores_outgoing_transactions_even_if_amount_matches(): void
    {
        // Etherscan's txlist returns BOTH incoming and outgoing transactions
        // for the queried address. Since this gateway uses one fixed shared
        // wallet address per currency (not a unique address per invoice),
        // an outgoing transfer (e.g. an admin sweeping funds out of the
        // gateway wallet) must never be mistaken for an incoming customer
        // payment just because its amount happens to match some open
        // invoice within tolerance.
        $scannerMock = Mockery::mock(EthereumScannerInterface::class);

        $invoice = new Invoice();
        $invoice->wallet_address = '0xGatewayAddress';
        $invoice->amount_crypto = '1.00000000'; // 1 ETH

        $scannerMock->shouldReceive('getCurrentBlockNumber')
            ->once()
            ->andReturn(100);

        $scannerMock->shouldReceive('getIncomingTransactions')
            ->with('0xGatewayAddress')
            ->once()
            ->andReturn([
                [
                    'hash' => '0x'.str_repeat('d', 64),
                    'from' => '0xGatewayAddress', // gateway wallet is the SENDER
                    'to' => '0xSomeExternalAddress', // not our invoice's address
                    'value' => '1000000000000000000', // exact match for 1 ETH
                    'blockNumber' => '90',
                ],
            ]);

        $strategy = new EthereumBlockchainStrategy($scannerMock);

        $results = $strategy->fetchIncomingPayments($invoice);

        $this->assertCount(0, $results);
    }

    public function test_it_matches_incoming_address_case_insensitively(): void
    {
        // Ethereum addresses are case-insensitive at the protocol level
        // (EIP-55 checksumming is a display convention, not a validity
        // rule), so a transaction's `to` field should match the invoice's
        // wallet_address regardless of letter casing.
        $scannerMock = Mockery::mock(EthereumScannerInterface::class);

        $invoice = new Invoice();
        $invoice->wallet_address = '0xGatewayAddress';
        $invoice->amount_crypto = '1.00000000';

        $scannerMock->shouldReceive('getCurrentBlockNumber')
            ->once()
            ->andReturn(100);

        $scannerMock->shouldReceive('getIncomingTransactions')
            ->with('0xGatewayAddress')
            ->once()
            ->andReturn([
                [
                    'hash' => '0x'.str_repeat('c', 64),
                    'from' => '0xUserAddress',
                    'to' => '0xGATEWAYADDRESS', // same address, different case
                    'value' => '1000000000000000000',
                    'blockNumber' => '90',
                ],
            ]);

        $strategy = new EthereumBlockchainStrategy($scannerMock);

        $results = $strategy->fetchIncomingPayments($invoice);

        $this->assertCount(1, $results);
        $this->assertEquals('0x'.str_repeat('c', 64), $results[0]['tx_hash']);
    }

}
