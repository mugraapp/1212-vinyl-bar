<?php

namespace Database\Factories;

use App\Models\Purchase;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Purchase>
 */
class PurchaseFactory extends Factory
{
    public function definition(): array
    {
        $date = fake()->dateTimeBetween('-1 month', 'now');

        return [
            'supplier_id' => Supplier::factory(),
            'date' => $date,
            'payment_type' => 'cash',
            'category' => 'coffee',
            'amount' => 1180,
            'tax' => 180,
            'paid_at' => $date,
        ];
    }

    public function invoice(): static
    {
        return $this->state(fn () => [
            'payment_type' => 'invoice',
            'document_number' => fake()->numerify('F-####/26'),
            'due_date' => now()->addDays(15),
            'paid_at' => null,
        ]);
    }
}
