<?php

declare(strict_types=1);

namespace App\Modules\Invoices\Application\Service;

use App\Modules\Invoices\Domain\Models\Invoice;
use App\Modules\Invoices\Http\Requests\CreateInvoiceRequest;

interface InvoiceService
{
    public function createInvoice(array $data, string $merchantId): Invoice;

    public function expireExpiredInvoices(): int;

}
