<?php

namespace Database\Factories;

use App\Models\Dj;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Dj>
 */
class DjFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'DJ '.fake()->unique()->firstName(),
            'instagram' => null,
            'genres' => fake()->randomElement(['house', 'disco', 'jazz', 'soul', 'funk']),
            'is_resident' => false,
        ];
    }
}
