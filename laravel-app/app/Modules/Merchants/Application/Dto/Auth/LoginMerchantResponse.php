<?php

declare(strict_types=1);

namespace App\Modules\Merchants\Application\Dto\Auth;

use App\Modules\Merchants\Domain\Models\Merchant;

final readonly class LoginMerchantResponse
{
    public function __construct(
        public string $id,
        public string $email,
        public string $name,
        public string $token,
    ) {
    }

    public static function fromMerchantAndToken(Merchant $merchant, string $token): self
    {
        return new self(
            id: $merchant->id,
            email: $merchant->email,
            name: $merchant->name,
            token: $token,
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'email' => $this->email,
            'name' => $this->name,
            'token' => $this->token,
        ];
    }
}
