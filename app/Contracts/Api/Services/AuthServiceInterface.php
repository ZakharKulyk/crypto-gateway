<?php

declare(strict_types=1);

namespace App\Contracts\Api\Services;

interface AuthServiceInterface
{
    /**
     * Handle user registration.
     *
     * @param array $data
     * @return array
     */
    public function register(array $data): array;

    /**
     * Handle user login.
     *
     * @param array $credentials
     * @return array
     */
    public function login(array $credentials): array;

    /**
     * Handle user logout.
     *
     * @return void
     */
    public function logout(): void;
}
