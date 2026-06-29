<?php

declare(strict_types=1);

namespace App\Modules\Merchants\Application\Service\Implementations;

use App\Modules\Merchants\Application\Dto\Auth\LoginMerchantResponse;
use App\Modules\Merchants\Application\Dto\Auth\RegisterMerchantResponse;
use App\Modules\Merchants\Application\Service\MerchantAuthService;
use App\Modules\Merchants\Domain\Models\Merchant;
use App\Modules\Merchants\Http\Requests\Auth\LoginMerchantRequest;
use App\Modules\Merchants\Http\Requests\Auth\RegisterMerchantRequest;
use App\Modules\Merchants\Http\Responses\Auth\RotateMerchantResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MerchantAuthServiceImplementation implements MerchantAuthService
{
    public function register(RegisterMerchantRequest $request): RegisterMerchantResponse
    {
        // Validate and create a new Merchant
        // The Merchant model uses HasApiTokens and has a password cast to "hashed",
        // so creating with the validated data will automatically hash the password.
        $data = $request->validated();

        $data['webhook_secret'] = 'whsec_' . Str::random(32);

        /** @var Merchant $merchant */
        $merchant = Merchant::create($data);

        // Ensure attributes populated from DB defaults and casts are applied
        $merchant->refresh();

        // Return DTO instead of raw model
        return RegisterMerchantResponse::fromMerchant($merchant);
    }

    public function login(LoginMerchantRequest $request): LoginMerchantResponse
    {
        $data = $request->validated();

        $merchant = Merchant::where('email', $data['email'])->first();

        if (!$merchant || !Hash::check($data['password'], $merchant->password)) {
            throw ValidationException::withMessages(['email' => ['The provided credentials are incorrect.']]);
        }

        if (!$merchant->isActive()) {
            throw ValidationException::withMessages(['status' => ['Merchant is not active.']]);
        }

        // Issue a token for API usage.
        $token = $merchant->createToken('api-token')->plainTextToken;

        // Return DTO instead of raw model/array
        return LoginMerchantResponse::fromMerchantAndToken($merchant, $token);
    }

    public function rotate(Merchant $merchant): RotateMerchantResponse
    {
        // 1. remove previous tokens
        $merchant->tokens()->delete();

        // 2. generate new webhook secret
        $newWebhookSecret = 'whsec_' . Str::random(32);
        $merchant->update([
            'webhook_secret' => $newWebhookSecret
        ]);

        // 3. create new api-token
        $newToken = $merchant->createToken('api-token')->plainTextToken;

        return RotateMerchantResponse::fromTokenAndSecret($newToken, $newWebhookSecret);
    }
}
