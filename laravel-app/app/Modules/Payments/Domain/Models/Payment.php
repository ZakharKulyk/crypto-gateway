<?php

declare(strict_types=1);

namespace App\Modules\Payments\Domain\Models;

use App\Modules\Invoices\Domain\Models\Invoice;
use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    /** @use HasFactory<PaymentFactory> */
    use HasFactory;
    use HasUuids;

    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'invoice_id',
        'tx_hash',
        'chain',
        'transfer_index',
        'from_address',
        'to_address',
        'amount_received',
        'network',
        'confirmations',
        'confirmations_required',
        'block_number',
        'detected_at',
        'confirmed_at',
    ];

    protected function casts(): array
    {
        return [
            'amount_received' => 'decimal:8',
            'confirmations' => 'integer',
            'confirmations_required' => 'integer',
            'block_number' => 'integer',
            'detected_at' => 'datetime',
            'confirmed_at' => 'datetime',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function isConfirmed(): bool
    {
        return $this->confirmations >= $this->confirmations_required;
    }

    public function getConfirmationProgress(): float
    {
        if ($this->confirmations_required === 0) {
            return 0.0;
        }

        return min(($this->confirmations / $this->confirmations_required) * 100, 100.0);
    }

    public static function newFactory()
    {
        return PaymentFactory::new();
    }

}
