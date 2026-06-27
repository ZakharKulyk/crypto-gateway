<?php

declare(strict_types=1);

namespace App\Modules\Merchants\Infrastructure\Console;

use App\Modules\Merchants\Domain\Models\Merchant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Manual admin-driven merchant activation.
 *
 * Why this exists: merchants are created with status PENDING_VERIFICATION
 * (see Merchant::$attributes default), and Merchant::login() explicitly
 * rejects non-active merchants.
 */
class ActivateMerchantCommand extends Command
{
    protected $signature = 'merchants:activate {email : Email address of the merchant to activate}';

    protected $description = 'Activate a merchant account that is pending verification';

    public function handle(): int
    {
        $email = $this->argument('email');

        $merchant = Merchant::where('email', $email)->first();

        if (!$merchant) {
            $this->error("No merchant found with email: {$email}");
            return Command::FAILURE;
        }

        if ($merchant->isActive()) {
            $this->info("Merchant {$email} is already active.");
            return Command::SUCCESS;
        }

        if ($merchant->isSuspended()) {
            if (!$this->confirm("Merchant {$email} is currently SUSPENDED. Activate anyway?")) {
                return Command::FAILURE;
            }
        }

        $merchant->activate();

        Log::info('Merchant activated via admin command', [
            'merchant_id' => $merchant->id,
            'email' => $merchant->email,
        ]);

        $this->info("Merchant {$email} has been activated.");

        return Command::SUCCESS;
    }
}
