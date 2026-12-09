<?php

namespace Database\Factories;

use App\Models\Badge;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Badge>
 */
class BadgeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => rtrim(fake()->sentence(2), '.'),
            'description' => fake()->sentence(),
            'icon_path' => 'badges/'.Str::random(40).'.png',
            'trigger_type' => Badge::TRIGGER_QUIZ_PASSED,
            'requirement_value' => null,
        ];
    }
}
