<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\Invoice;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'type' => 'invoice',
            'number' => fake()->unique()->numerify('###/2027'),
            'date' => '2027-02-15',
            'due_date' => '2027-03-01',
            'client_name' => 'Клиент',
        ];
    }
}
