<?php

namespace Database\Factories;

use App\Models\Employee;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Employee>
 */
class EmployeeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'position' => 'barista',
            'pay_type' => 'monthly',
            'monthly_salary' => 30000,
            'is_active' => true,
        ];
    }

    public function daily(int $rate = 1500): static
    {
        return $this->state(['pay_type' => 'daily', 'daily_rate' => $rate, 'monthly_salary' => null]);
    }
}
