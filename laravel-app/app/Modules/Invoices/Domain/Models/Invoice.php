<?php

declare(strict_types=1);

namespace App\Modules\Invoices\Domain\Models;

use App\Modules\Wallets\Domain\Models\Wallet;
use App\Modules\Invoices\Domain\Enums\InvoiceStatus;
use App\Modules\Merchants\Domain\Models\Merchant;
use App\Modules\Payments\Domain\Models\Payment;
use Database\Factories\InvoiceFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property string $id
 * @property string $merchant_id
 * @property float $amount_usd
 * @property string $amount_crypto
 * @property string $currency
 * @property float $rate_at_creation
 * @property string $rate_source
 * @property string $wallet_address
 * @property string|null $wallet_id
 * @property InvoiceStatus $status
 * @property string|null $payment_uri
 */
class Invoice extends Model
{
    /** @use HasFactory<InvoiceFactory> */
    use HasFactory;
    use HasUuids;
    use SoftDeletes;

    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'merchant_id',
        'amount_usd',
        'amount_crypto',
        'currency',
        'rate_at_creation',
        'rate_source',
        'wallet_address',
        'wallet_id',
        'payment_uri',
        'status',
        'order_id',
        'description',
        'redirect_url',
        'metadata',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => InvoiceStatus::class,
            'amount_usd' => 'decimal:2',
            'amount_crypto' => 'decimal:8',
            'rate_at_creation' => 'decimal:8',
            'metadata' => 'array',
            'expires_at' => 'datetime',
        ];
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function transitionTo(InvoiceStatus $newStatus): bool
    {
        if (!$this->status->canTransitionTo($newStatus)) {
            return false;
        }

        $this->update(['status' => $newStatus]);

        return true;
    }

    public function markAsConfirming(): bool
    {
        return $this->transitionTo(InvoiceStatus::CONFIRMING);
    }

    public function markAsConfirmed(): bool
    {
        return $this->transitionTo(InvoiceStatus::CONFIRMED);
    }

    public function markAsSettled(): bool
    {
        return $this->transitionTo(InvoiceStatus::SETTLED);
    }

    public function markAsExpired(): bool
    {
        return $this->transitionTo(InvoiceStatus::EXPIRED);
    }

    public function markAsFailed(): bool
    {
        return $this->transitionTo(InvoiceStatus::FAILED);
    }

    public function scopeForMerchant(Builder $query, Merchant $merchant): Builder
    {
        return $query->where('merchant_id', $merchant->id);
    }

    public function scopeWithStatus(Builder $query, InvoiceStatus|string $status): Builder
    {
        return $query->where('status', $status);
    }

    public function scopeWithCurrency(Builder $query, string $currency): Builder
    {
        return $query->where('currency', $currency);
    }

    public function scopeCreatedBetween(Builder $query, \DateTimeInterface $from, \DateTimeInterface $to): Builder
    {
        return $query->whereBetween('created_at', [$from, $to]);
    }

    public function scopeWithOrderId(Builder $query, string $orderId): Builder
    {
        return $query->where('order_id', $orderId);
    }

    public function scopeExpired(Builder $query): Builder
    {
        return $query->where('expires_at', '<', now());
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('expires_at', '>', now());
    }


    public function scopePending(Builder $query): Builder
    {
        return $query->withStatus(InvoiceStatus::PENDING);
    }

    public function scopeConfirming(Builder $query): Builder
    {
        return $query->withStatus(InvoiceStatus::CONFIRMING);
    }

    public function scopeConfirmed(Builder $query): Builder
    {
        return $query->withStatus(InvoiceStatus::CONFIRMED);
    }

    public function scopeSettled(Builder $query): Builder
    {
        return $query->withStatus(InvoiceStatus::SETTLED);
    }

    public function scopeFailed(Builder $query): Builder
    {
        return $query->withStatus(InvoiceStatus::FAILED);
    }

    public function isExpired(): bool
    {
        return now()->isAfter($this->expires_at);
    }

    public function isActive(): bool
    {
        return !$this->isExpired() && !$this->status->isTerminal();
    }

    public function scopeFilteredDates(Builder $query, ?string $from, ?string $to): Builder
    {
        if ($from) {
            $query->where('created_at', '>=', \Illuminate\Support\Carbon::parse($from)->startOfDay());
        }
        if ($to) {
            $query->where('created_at', '<=', \Illuminate\Support\Carbon::parse($to)->endOfDay());
        }
        return $query;
    }

    public static function newFactory()
    {
        return InvoiceFactory::new();
    }

}
