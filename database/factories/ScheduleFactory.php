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
            'type' => fake()->randomElement([Schedule::TYPE_RAYON, Schedule::TYPE_BATHROOM]),
            'day' => fake()->randomElement(Schedule::PICKET_DAYS),
            'task_type' => fn (array $attributes) => $attributes['type'] === Schedule::TYPE_BATHROOM
                ? 'Kamar Mandi'
                : 'Piket Rayon',
            'location_detail' => fake()->optional()->bothify('Gedung ? Lantai #'),
        ];
    }

    public function rayon(): static
    {
        return $this->state(fn () => [
            'type' => Schedule::TYPE_RAYON,
            'task_type' => 'Piket Rayon',
        ]);
    }

    public function bathroom(): static
    {
        return $this->state(fn () => [
            'type' => Schedule::TYPE_BATHROOM,
            'task_type' => 'Kamar Mandi',
        ]);
    }
}
