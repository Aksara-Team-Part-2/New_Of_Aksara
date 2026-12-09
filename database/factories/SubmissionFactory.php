<?php

namespace Database\Factories;

use App\Models\Assignment;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Submission>
 */
class SubmissionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'assignment_id' => Assignment::factory(),
            'student_id' => User::factory()->student(),
            'file_path' => 'submissions/'.Str::random(40).'.pdf',
            'grade' => null,
            'feedback' => null,
            'submitted_at' => now(),
        ];
    }

    /**
     * Kiriman yang sudah dinilai guru.
     */
    public function graded(): static
    {
        return $this->state(fn (array $attributes) => [
            'grade' => fake()->numberBetween(0, 100),
            'feedback' => fake()->sentence(),
        ]);
    }
}
