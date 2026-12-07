<?php

declare(strict_types=1);

namespace Tests\Feature\Invoices\Clients;

use App\Modules\Invoices\Application\Services\PaymentUriGeneratorService;
use App\Modules\Invoices\Infrastructure\Clients\EtherscanClient;
use App\Modules\Wallets\Domain\DepositNetwork;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class EtherscanClientTest extends TestCase
{
    public function test_configured_ethereum_chain_is_shared_by_wallets_scanner_and_payment_uri(): void
    {
        config(['gateway.networks.ethereum.chain' => 'MAINNET']);
        Http::fake(['*' => Http::response(['result' => '0x1'])]);

        (new EtherscanClient())->getCurrentBlockNumber();
        $uri = app(PaymentUriGeneratorService::class)->generate('ETH', '0xWallet', '0.5');

        $this->assertSame('ethereum:0xWallet@1?value=500000000000000000', $uri);
        $this->assertSame('mainnet', DepositNetwork::forCurrency('ETH'));
        Http::assertSent(fn (Request $request): bool => (int) $request['chainid'] === 1);
    }

    public function test_scanner_correctly_parses_hex_block_number_into_integer(): void
    {

        Http::fake([
            'api.etherscan.io/v2/api*' => Http::response([
                'jsonrpc' => '2.0',
                'id' => 83,
                'result' => '0x4b789' // hexadecimal for 309129
            ], 200)
        ]);

        $client = new EtherscanClient();

        $blockNumber = $client->getCurrentBlockNumber();

        $this->assertEquals(309129, $blockNumber);
    }

    public function test_scanner_returns_empty_array_on_etherscan_fake_200_ok_empty_transactions(): void
    {

        Http::fake([
            'api.etherscan.io/v2/api*' => Http::response([
                'status' => '0',
                'message' => 'No transactions found',
                'result' => 'No transactions found'
            ], 200)
        ]);

        $client = new EtherscanClient();

        $transactions = $client->getIncomingTransactions('0xEmptyWallet');

        $this->assertIsArray($transactions);
        $this->assertEmpty($transactions);
    }

    public function test_it_throws_exception_on_actual_etherscan_api_errors(): void
    {

        Http::fake([
            'api.etherscan.io/v2/api*' => Http::response([
                'status' => '0',
                'message' => 'NOTOK',
                'result' => 'Invalid API Key'
            ], 200)
        ]);

        $client = new EtherscanClient();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Etherscan API Error: Invalid API Key');

        $client->getIncomingTransactions('0xAnyWallet');
    }
}
