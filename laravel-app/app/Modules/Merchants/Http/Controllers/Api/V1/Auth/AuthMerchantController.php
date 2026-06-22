<?php

declare(strict_types=1);

namespace App\Modules\Merchants\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Modules\Merchants\Application\Service\MerchantAuthService;
use App\Modules\Merchants\Http\Requests\Auth\LoginMerchantRequest;
use App\Modules\Merchants\Http\Requests\Auth\RegisterMerchantRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthMerchantController extends Controller
{
    public function __construct(private MerchantAuthService $authService)
    {
    }

    public function register(RegisterMerchantRequest $request): JsonResponse
    {
        $response = $this->authService->register($request);

        return response()->json($response->toArray(), 201);
    }

    public function login(LoginMerchantRequest $request): JsonResponse
    {
        $response = $this->authService->login($request);

        return response()->json($response->toArray());
    }

    public function rotate(Request $request): JsonResponse
    {
        $merchant = $request->user('merchant_api');

        $response = $this->authService->rotate($merchant);

        return response()->json($response->toArray());
    }

}
