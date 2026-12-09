<?php

namespace Database\Factories;

use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<QuizAttempt>
 */
class QuizAttemptFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'quiz_id' => Quiz::factory(),
            'student_id' => User::factory()->student(),
            'score' => null,
            'started_at' => now(),
            'submitted_at' => null,
        ];
    }

    /**
     * Pengerjaan yang sudah dikirim.
     */
    public function submitted(): static
    {
        return $this->state(fn (array $attributes) => [
            'score' => fake()->numberBetween(0, 100),
            'submitted_at' => now(),
        ]);
    }
}
