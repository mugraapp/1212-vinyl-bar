<?php

namespace Database\Factories;

use App\Models\Event;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Event>
 */
class EventFactory extends Factory
{
    public function definition(): array
    {
        $start = fake()->dateTimeBetween('+1 day', '+6 weeks')->setTime(17, 0);

        return [
            'title' => fake()->randomElement(['Vinyl Session', 'Sunset Selectors', 'Digging Day', 'Afternoon Grooves']).' '.fake()->numberBetween(1, 99),
            'type' => fake()->randomElement(array_keys(Event::TYPES)),
            'artist' => fake()->name(),
            'starts_at' => $start,
            'ends_at' => (clone $start)->setTime(20, 0),
            'description' => fake()->paragraph(),
            'is_published' => true,
        ];
    }

    public function draft(): static
    {
        return $this->state(['is_published' => false]);
    }

    public function past(): static
    {
        return $this->state(fn () => ['starts_at' => fake()->dateTimeBetween('-6 weeks', '-2 days')->setTime(17, 0), 'ends_at' => null]);
    }
}
