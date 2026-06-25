<?php

declare(strict_types=1);

namespace Tests\Unit\Invoices\Blockchain;

use App\Modules\Invoices\Application\Services\Blockchain\BitcoinBlockchainStrategy;
use App\Modules\Invoices\Application\Services\Blockchain\BitcoinScannerInterface;

use App\Modules\Invoices\Domain\Models\Invoice;
use Mockery;
use Tests\TestCase;

class BitcoinBlockchainStrategyTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_successfully_matches_valid_bitcoin_transactions_within_threshold(): void
    {
        $scannerMock = Mockery::mock(BitcoinScannerInterface::class);

        $invoice = new Invoice();
        $invoice->wallet_address = 'tb1q_MY_STATIC_BTC_ADDRESS';
        $invoice->amount_crypto = '0.00200000';

        $scannerMock->shouldReceive('getCurrentBlockNumber')
            ->once()
            ->andReturn(845005);

        $scannerMock->shouldReceive('getIncomingTransactions')
            ->with('tb1q_MY_STATIC_BTC_ADDRESS')
            ->once()
            ->andReturn([
                [
                    'txid' => 'btc_valid_tx_hash',
                    'vout' => [
                        [
                            'scriptpubkey_address' => 'tb1q_some_change_address',
                            'value' => 500000
                        ],
                        [
                            'scriptpubkey_address' => 'tb1q_MY_STATIC_BTC_ADDRESS',
                            'value' => 200100
                        ]
                    ],
                    'status' => [
                        'confirmed' => true,
                        'block_height' => 844996,
                    ]
                ],

                [
                    'txid' => 'btc_invalid_tx_hash',
                    'vout' => [
                        [
                            'scriptpubkey_address' => 'tb1q_MY_STATIC_BTC_ADDRESS',
                            'value' => 50000
                        ]
                    ],
                    'status' => [
                        'confirmed' => true,
                        'block_height' => 844996,
                    ]
                ]
            ]);

        $strategy = new BitcoinBlockchainStrategy($scannerMock);

        $results = $strategy->fetchIncomingPayments($invoice);

        $this->assertCount(1, $results);
        $this->assertEquals('btc_valid_tx_hash', $results[0]['tx_hash']);
        $this->assertEquals(0.002001, $results[0]['amount_received']);
        $this->assertEquals(10, $results[0]['confirmations']);
    }
}
