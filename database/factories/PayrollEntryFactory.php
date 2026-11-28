<?php

namespace Database\Factories;

use App\Models\Employee;
use App\Models\PayrollEntry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PayrollEntry>
 */
class PayrollEntryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'employee_id' => Employee::factory(),
            'type' => 'salary',
            'date' => now()->format('Y-m-d'),
            'amount' => 30000,
        ];
    }
}
