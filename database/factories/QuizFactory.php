<?php

namespace Database\Factories;

use App\Models\Quiz;
use App\Models\SchoolClass;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Quiz>
 */
class QuizFactory extends Factory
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
            'title' => 'Kuis '.rtrim(fake()->sentence(3), '.'),
            'duration_minutes' => 30,
            'passing_score' => 70,
        ];
    }
}
