<?php

declare(strict_types=1);

namespace App\Modules\Wallets\Infrastructure\Console;

use App\Modules\Merchants\Domain\Models\Merchant;
use App\Modules\Wallets\Domain\DepositNetwork;
use App\Modules\Wallets\Domain\Models\Wallet;
use App\Modules\Wallets\Domain\ReceivingAddress;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ImportAddressesCommand extends Command
{
    protected $signature = 'wallets:import-addresses {merchant-id} {currency} {file}';
    protected $description = 'Import public receiving addresses into a merchant pool';

    public function handle(): int
    {
        $merchantId = $this->argument('merchant-id');
        $currency = strtoupper($this->argument('currency'));
        $file = $this->argument('file');
        if (!Merchant::whereKey($merchantId)->exists() || !is_file($file) || !is_readable($file)) {
            $this->error('Provide an existing merchant ID and a readable address file.');
            return self::FAILURE;
        }
        try {
            $network = DepositNetwork::forCurrency($currency);
            $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            if ($lines === false) {
                throw new InvalidArgumentException('Cannot read address file.');
            }
            DB::transaction(function () use ($lines, $currency, $network, $merchantId) {
                foreach ($lines as $line => $raw) {
                    try {
                        $address = ReceivingAddress::normalize($currency, $network, trim($raw));
                    } catch (InvalidArgumentException $exception) {
                        throw new InvalidArgumentException('Line '.($line + 1).': '.$exception->getMessage());
                    }
                    $wallet = Wallet::firstOrCreate(compact('currency', 'network', 'address'), [
                        'merchant_id' => $merchantId,
                    ]);
                    if ($wallet->merchant_id !== $merchantId) {
                        throw new InvalidArgumentException("Address $address already belongs to another pool.");
                    }
                }
            }, 3);
        } catch (InvalidArgumentException $exception) {
            $this->error($exception->getMessage());
            return self::FAILURE;
        }

        $this->info("Imported $currency addresses for $merchantId on $network.");
        return self::SUCCESS;
    }
}
