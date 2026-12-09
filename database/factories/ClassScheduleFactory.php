<?php

namespace Database\Factories;

use App\Models\ClassSchedule;
use App\Models\SchoolClass;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ClassSchedule>
 */
class ClassScheduleFactory extends Factory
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
            'day' => fake()->randomElement(ClassSchedule::DAYS),
            'start_time' => '07:30:00',
            'end_time' => '09:00:00',
            'meeting_link' => 'https://meet.google.com/'.fake()->bothify('???-????-???'),
        ];
    }
}
