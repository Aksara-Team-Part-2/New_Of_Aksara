<?php

namespace Database\Factories;

use App\Models\Material;
use App\Models\SchoolClass;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Material>
 */
class MaterialFactory extends Factory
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
            'file_path' => 'materials/'.Str::random(40).'.pdf',
        ];
    }
}
