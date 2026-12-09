<?php

namespace Database\Factories;

use App\Models\PointLog;
use App\Models\QuizAttempt;
use App\Models\SchoolClass;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PointLog>
 */
class PointLogFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->student(),
            'class_id' => SchoolClass::factory(),
            'submission_id' => Submission::factory(),
            'quiz_attempt_id' => null,
            'points' => 10,
        ];
    }

    /**
     * XP dari pengerjaan kuis, bukan dari kiriman tugas (D-33).
     * Kalau pengerjaannya sudah dipilih lewat for(), pengerjaan itu yang dipakai.
     */
    public function forQuizAttempt(): static
    {
        return $this->state(fn (array $attributes) => [
            'submission_id' => null,
            'quiz_attempt_id' => $attributes['quiz_attempt_id'] ?? QuizAttempt::factory(),
        ]);
    }
}
