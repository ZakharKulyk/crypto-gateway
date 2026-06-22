<?php

declare(strict_types=1);

namespace App\Modules\Merchants\Domain\Models;

use App\Modules\Invoices\Domain\Models\Invoice;
use App\Modules\Merchants\Domain\Enums\MerchantStatus;
use App\Modules\Wallets\Domain\Models\Wallet;
use Database\Factories\MerchantFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class Merchant extends Authenticatable
{
    /** @use HasFactory<MerchantFactory> */
    use HasFactory;
    use HasUuids;
    use Notifiable;
    use HasApiTokens;
    use SoftDeletes;

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'name',
        'email',
        'password',
        'company_name',
        'website',
        'status',
        'webhook_url',
        'webhook_secret',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'webhook_secret',
    ];

    protected $casts = [
        'status' => MerchantStatus::class,
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    protected $attributes = [
        'status' => MerchantStatus::PENDING_VERIFICATION->value,
    ];

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function wallets(): HasMany
    {
        return $this->hasMany(Wallet::class);
    }

    public function isActive(): bool
    {
        return $this->status === MerchantStatus::ACTIVE;
    }

    public function isSuspended(): bool
    {
        return $this->status === MerchantStatus::SUSPENDED;
    }

    public function activate(): void
    {
        $this->update(['status' => MerchantStatus::ACTIVE]);
    }

    public function suspend(): void
    {
        $this->update(['status' => MerchantStatus::SUSPENDED]);
    }

    public function getInvoiceStats(): array
    {
        return [
            'total' => $this->invoices()->count(),
            'pending' => $this->invoices()->where('status', 'pending')->count(),
            'confirmed' => $this->invoices()->where('status', 'confirmed')->count(),
            'settled' => $this->invoices()->where('status', 'settled')->count(),
            'failed' => $this->invoices()->where('status', 'failed')->count(),
            'expired' => $this->invoices()->where('status', 'expired')->count(),
        ];
    }

    public static function newFactory()
    {
        return MerchantFactory::new();
    }

}
