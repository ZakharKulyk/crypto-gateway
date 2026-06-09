<?php

declare(strict_types=1);

namespace App\Modules\Invoices\Infrastructure\Console;

use App\Modules\Invoices\Application\Service\InvoiceService;
use App\Modules\Invoices\Domain\Enums\InvoiceStatus;
use App\Modules\Invoices\Domain\Models\Invoice;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ExpireInvoiceCommand extends Command
{

    protected $signature = 'invoices:expire';
    protected $description = 'Expire invoices that have exceeded 30 min TLL';

    public function __construct(private InvoiceService $invoiceService)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $affectedRows = $this->invoiceService->expireExpiredInvoices();

        if ($affectedRows > 0) {
            Log::info("Expired {$affectedRows} invoices that exceeded 30 min TTL.");
            $this->info("Successfully expired {$affectedRows} invoices.");
        }

        return Command::SUCCESS;
    }

}
