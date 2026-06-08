<?php

declare(strict_types=1);

namespace App\Modules\Invoices\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CreateInvoiceRequest extends FormRequest
{

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }


    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'amount_usd' => ['required', 'numeric', 'min:0.01'],
            'currency' => ['required', 'string', 'in:USDT,BTC,ETH'],
            'order_id' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:255'],
            'redirect_url' => ['nullable', 'url', 'max:255'],
        ];
    }
}
