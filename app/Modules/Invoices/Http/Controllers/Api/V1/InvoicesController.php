<?php

declare(strict_types=1);

namespace App\Modules\Invoices\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Modules\Invoices\Application\Service\InvoiceService;
use App\Modules\Invoices\Domain\Models\Invoice;
use App\Modules\Invoices\Http\Requests\CreateInvoiceRequest;
use Illuminate\Support\Facades\Gate;


class InvoicesController extends Controller
{

    public function __construct(private InvoiceService $invoiceService)
    {
    }

    public function create(CreateInvoiceRequest $request)
    {
        Gate::forUser($request->user())->authorize('create', Invoice::class);

        $this->invoiceService->createInvoice($request);

    }

}
