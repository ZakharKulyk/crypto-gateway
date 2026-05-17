<?php

declare(strict_types=1);


namespace App\Services;

use App\Contracts\Api\Services\AuthServiceInterface;

class AuthService implements AuthServiceInterface
{

    public function register(array $data): array
    {
        // TODO: Implement register() method.
    }

    public function login(array $credentials): array
    {
        // TODO: Implement login() method.
    }

    public function logout(): void
    {
        // TODO: Implement logout() method.
    }
}
