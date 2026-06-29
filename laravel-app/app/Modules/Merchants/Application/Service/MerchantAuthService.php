<?php

declare(strict_types=1);

namespace App\Modules\Merchants\Application\Service;

use App\Modules\Merchants\Application\Dto\Auth\LoginMerchantResponse;
use App\Modules\Merchants\Application\Dto\Auth\RegisterMerchantResponse;
use App\Modules\Merchants\Domain\Models\Merchant;
use App\Modules\Merchants\Http\Requests\Auth\LoginMerchantRequest;
use App\Modules\Merchants\Http\Requests\Auth\RegisterMerchantRequest;
use App\Modules\Merchants\Http\Responses\Auth\RotateMerchantResponse;

interface MerchantAuthService
{
    public function register(RegisterMerchantRequest $request): RegisterMerchantResponse;

    public function login(LoginMerchantRequest $request): LoginMerchantResponse;

    public function rotate(Merchant $merchant): RotateMerchantResponse;

}
