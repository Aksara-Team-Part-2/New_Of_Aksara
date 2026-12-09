<?php

namespace Database\Factories;

use App\Models\Quiz;
use App\Models\QuizQuestion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<QuizQuestion>
 */
class QuizQuestionFactory extends Factory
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
            'question' => fake()->sentence().'?',
            'option_a' => fake()->words(3, true),
            'option_b' => fake()->words(3, true),
            'option_c' => fake()->words(3, true),
            'option_d' => fake()->words(3, true),
            'answer' => fake()->randomElement(QuizQuestion::CHOICES),
        ];
    }
}
