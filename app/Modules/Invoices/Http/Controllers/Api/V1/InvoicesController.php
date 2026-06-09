<?php

declare(strict_types=1);

namespace App\Modules\Invoices\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Modules\Invoices\Application\Service\InvoiceService;
use App\Modules\Invoices\Domain\Models\Invoice;
use App\Modules\Invoices\Http\Requests\CreateInvoiceRequest;
use App\Modules\Invoices\Http\Resources\InvoiceResource;
use Illuminate\Support\Facades\Gate;


class InvoicesController extends Controller
{

    public function __construct(private InvoiceService $invoiceService)
    {
    }

    public function create(CreateInvoiceRequest $request)
    {
        $merchant = $request->user('merchant_api');

        Gate::forUser($merchant)->authorize('create', Invoice::class);

        $invoice = $this->invoiceService->createInvoice($request->validated(), (string) $merchant->id);

        return (new InvoiceResource($invoice))->additional([
            'payment_uri' => $invoice->payment_uri,
        ])->response()->setStatusCode(201);
    }

}
