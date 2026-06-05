<?php

declare(strict_types=1);

namespace App\Modules\Merchants\Application\Service;

use App\Modules\Auth\Http\Requests\LoginMerchantRequest;
use App\Modules\Auth\Http\Requests\RegisterMerchantRequest;
use App\Modules\Merchants\Application\Dto\LoginMerchantResponse;
use App\Modules\Merchants\Application\Dto\RegisterMerchantResponse;

interface MerchantAuthService
{
    public function register(RegisterMerchantRequest $request): RegisterMerchantResponse;

    public function login(LoginMerchantRequest $request): LoginMerchantResponse;

}
