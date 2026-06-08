<?php

declare(strict_types=1);

namespace App\Modules\Merchants\Application\Service;

use App\Modules\Merchants\Application\Dto\LoginMerchantResponse;
use App\Modules\Merchants\Application\Dto\RegisterMerchantResponse;
use App\Modules\Merchants\Http\Requests\Auth\LoginMerchantRequest;
use App\Modules\Merchants\Http\Requests\Auth\RegisterMerchantRequest;

interface MerchantAuthService
{
    public function register(RegisterMerchantRequest $request): RegisterMerchantResponse;

    public function login(LoginMerchantRequest $request): LoginMerchantResponse;

}
