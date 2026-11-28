<?php

namespace Database\Factories;

use App\Models\FiscalReport;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FiscalReport>
 */
class FiscalReportFactory extends Factory
{
    public function definition(): array
    {
        return [
            'date' => fake()->unique()->dateTimeBetween('-1 month', 'now')->format('Y-m-d'),
            'turnover_18' => 11800,
            'vat_18' => 1800,
            'turnover_10' => 0,
            'vat_10' => 0,
            'turnover_5' => 0,
            'vat_5' => 0,
            'turnover_0' => 0,
            'vat_0' => 0,
            'cash' => 8000,
            'card' => 3800,
        ];
    }
}
