<?php

namespace Database\Factories;

use App\Modules\Merchants\Domain\Enums\MerchantStatus;
use App\Modules\Merchants\Domain\Models\Merchant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class MerchantFactory extends Factory
{
    protected $model = Merchant::class;

    public function definition(): array
    {
        return [
            'id' => (string) Str::uuid(),
            'name' => $this->faker->company(),
            'email' => $this->faker->unique()->companyEmail(),
            'password' => bcrypt('password'),
            'company_name' => $this->faker->company(),
            'website' => $this->faker->url(),
            'status' => MerchantStatus::ACTIVE,
            'webhook_url' => $this->faker->url(),
            'webhook_secret' => Str::random(32),
            'api_requests_count' => 0,
            'api_requests_reset_at' => now(),
            'remember_token' => Str::random(10),
        ];
    }

    public function pendingVerification(): self
    {
        return $this->state(fn (array $attributes) => [
            'status' => MerchantStatus::PENDING_VERIFICATION,
        ]);
    }

    public function active(): self
    {
        return $this->state(fn (array $attributes) => [
            'status' => MerchantStatus::ACTIVE,
        ]);
    }

    public function suspended(): self
    {
        return $this->state(fn (array $attributes) => [
            'status' => MerchantStatus::SUSPENDED,
        ]);
    }
}

