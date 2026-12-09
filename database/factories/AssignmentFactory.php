<?php

namespace Database\Factories;

use App\Models\Assignment;
use App\Models\SchoolClass;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Assignment>
 */
class AssignmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'class_id' => SchoolClass::factory(),
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'deadline' => now()->addWeek(),
        ];
    }

    /**
     * Deadline sudah lewat.
     */
    public function pastDeadline(): static
    {
        return $this->state(fn (array $attributes) => [
            'deadline' => now()->subDay(),
        ]);
    }
}
