<?php

declare(strict_types=1);

namespace App\Modules\Merchants\Application\Dto\Auth;

use App\Modules\Merchants\Domain\Models\Merchant;

final readonly class RegisterMerchantResponse
{
    public function __construct(
        public string $id,
        public string $email,
        public string $name,
        public string $status,
    ) {
    }

    public static function fromMerchant(Merchant $merchant): self
    {
        return new self(
            id: $merchant->id,
            email: $merchant->email,
            name: $merchant->name,
            status: $merchant->status->label(),
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'email' => $this->email,
            'name' => $this->name,
            'status' => $this->status,
        ];
    }
}
