<?php
//
//declare(strict_types=1);
//
//namespace Tests\Feature\Invoices\Clients;
//
//
//use App\Modules\Invoices\Domain\Exceptions\BlockstreamHttpException;
//use App\Modules\Invoices\Infrastructure\Clients\MempoolBitcoinClient;
//use Illuminate\Http\Client\RequestException;
//use Illuminate\Support\Facades\Http;
//use RuntimeException;
//use Tests\TestCase;
//
//class BlockstreamClientTest extends TestCase
//{
//    public function test_scanner_correctly_parses_plain_text_block_number_into_integer(): void
//    {
//        Http::fake([
//            'blockstream.info/testnet4/api/blocks/tip/height' => Http::response('845025')
//        ]);
//
//        $client = new MempoolBitcoinClient();
//        $blockNumber = $client->getCurrentBlockNumber();
//
//        $this->assertEquals(845025, $blockNumber);
//    }
//
//    public function test_scanner_returns_empty_array_on_empty_transactions_response(): void
//    {
//        Http::fake([
//            'blockstream.info/testnet4/api/address/*' => Http::response([])
//        ]);
//
//        $client = new MempoolBitcoinClient();
//        $transactions = $client->getIncomingTransactions('tb1q_empty');
//
//        $this->assertIsArray($transactions);
//        $this->assertEmpty($transactions);
//    }
//
////    public function test_throws_exception_on_http_error_statuses(): void
////    {
////        Http::fake([
////            'blockstream.info/testnet4/api/address/*' => Http::response('Internal Server Error', 500)
////        ]);
////
////        $client = new MempoolBitcoinClient();
////
////        $this->expectException(RuntimeException::class);
////        $this->expectExceptionMessage(
////            'Blockstream HTTP request failed with status: 500'
////        );
////
////        $client->getIncomingTransactions('tb1q_any');
////    }
//}
