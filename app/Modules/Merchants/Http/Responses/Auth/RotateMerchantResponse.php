<?php

declare(strict_types=1);


namespace App\Modules\Merchants\Http\Responses\Auth;

use App\Modules\Merchants\Domain\Models\Merchant;

readonly class RotateMerchantResponse
{
    public function __construct(
        public string $token,
        public string $webhookSecret
    )
    {
    }

    public static function fromTokenAndSecret(string $token, string $webhookSecret): self
    {
        return new self($token, $webhookSecret);
    }

    public function toArray(): array
    {
        return [
            'token' => $this->token,
            'webhook_secret' => $this->webhookSecret,
        ];
    }
}
