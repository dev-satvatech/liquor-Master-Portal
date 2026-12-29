<?php

namespace Database\Factories;

use App\Models\Department;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Department>
 */
class DepartmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = 'Test department '.fake()->unique()->numberBetween(1, 999999);

        return [
            'department_name' => $name,
            'department_slug' => Str::slug($name),
        ];
    }

    public function inactive(): static
    {
        return $this->state(['department_is_active' => false]);
    }
}
