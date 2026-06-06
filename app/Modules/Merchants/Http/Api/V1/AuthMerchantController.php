<?php

declare(strict_types=1);

namespace App\Modules\Merchants\Http\Api\V1;

use App\Http\Controllers\Controller;
use App\Modules\Auth\Http\Requests\LoginMerchantRequest;
use App\Modules\Auth\Http\Requests\RegisterMerchantRequest;
use App\Modules\Merchants\Application\Service\MerchantAuthService;
use Illuminate\Http\Request;

class AuthMerchantController extends Controller
{
    private MerchantAuthService $authService;

    public function __construct(MerchantAuthService $authService)
    {
        $this->authService = $authService;
    }

    public function register(RegisterMerchantRequest $request)
    {
        $response = $this->authService->register($request);

        return response()->json($response->toArray(), 201);
    }

    public function login(LoginMerchantRequest $request)
    {
        $response = $this->authService->login($request);

        return response()->json($response->toArray());
    }

}
