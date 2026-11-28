<?php

namespace Database\Factories;

use App\Models\Course;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Course>
 */
class CourseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Курс '.fake()->unique()->numberBetween(1, 9999),
            'format' => 'course',
            'summary' => fake()->sentence(),
            'description' => fake()->paragraph(),
            'duration' => '4 недели',
            'max_students' => 3,
            'price_eur' => 120,
            'is_active' => true,
        ];
    }
}
