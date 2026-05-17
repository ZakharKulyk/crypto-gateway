<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Auth;

use App\Contracts\Api\Services\AuthServiceInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterUserRequest;

class AuthController extends Controller
{
    public function __construct(private readonly AuthServiceInterface $authService)
    {
    }


    public function registerUser(RegisterUserRequest $request)
    {

    }
}
