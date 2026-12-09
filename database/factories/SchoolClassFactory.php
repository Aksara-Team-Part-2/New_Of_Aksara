<?php

namespace Database\Factories;

use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SchoolClass>
 */
class SchoolClassFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'X IPA '.fake()->numberBetween(1, 9).' - Fisika',
            'teacher_id' => User::factory()->teacher(),
            'leaderboard_enabled' => true,
        ];
    }

    /**
     * Leaderboard kelas dimatikan guru.
     */
    public function withoutLeaderboard(): static
    {
        return $this->state(fn (array $attributes) => [
            'leaderboard_enabled' => false,
        ]);
    }
}
