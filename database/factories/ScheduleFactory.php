<?php

namespace Database\Factories;

use App\Models\Schedule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Schedule>
 */
class ScheduleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'day' => fake()->randomElement(Schedule::DAYS),
            'task_type' => fake()->randomElement(['Piket Rayon', 'Kamar Mandi', 'Piket Kelas']),
            'location_detail' => fake()->optional()->bothify('Gedung ? Lantai #'),
        ];
    }
}
