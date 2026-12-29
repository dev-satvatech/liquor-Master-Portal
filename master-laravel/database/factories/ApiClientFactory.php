<?php

namespace Database\Factories;

use App\Enums\ApiClientStatus;
use App\Models\ApiClient;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ApiClient>
 */
class ApiClientFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $number = fake()->unique()->numberBetween(1, 999999);

        return [
            'name' => "Test website {$number}",
            'website_url' => "https://site{$number}.example.com",
            'status' => ApiClientStatus::Active,
            'starts_on' => now()->subMonth()->toDateString(),
            'ends_on' => now()->addYear()->toDateString(),
        ];
    }

    public function suspended(): static
    {
        return $this->state(['status' => ApiClientStatus::Suspended]);
    }

    public function expired(): static
    {
        return $this->state(['ends_on' => now()->subDays(2)->toDateString()]);
    }

    public function scheduled(): static
    {
        return $this->state(['starts_on' => now()->addDays(2)->toDateString()]);
    }
}
