<?php

declare(strict_types=1);

namespace App\Modules\Invoices\Http\Resources;

use App\Modules\Invoices\Domain\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property Invoice $resource
 * @mixin Invoice
 */
class InvoiceResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'merchant_id' => $this->merchant_id,
            'amount_usd' => $this->amount_usd,
            'amount_crypto' => $this->amount_crypto,
            'currency' => $this->currency,
            'rate_at_creation' => $this->rate_at_creation,
            'rate_source' => $this->rate_source,
            'wallet_address' => $this->wallet_address,
            'status' => $this->status,
        ];
    }

}
