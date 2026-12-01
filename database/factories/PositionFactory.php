<?php

namespace Database\Factories;

use App\Models\Position;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Position>
 */
class PositionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->randomElement([
                'Ketua Rayon',
                'Wakil Ketua',
                'Sekretaris',
                'Bendahara',
                'Kedutaan Kebersihan',
                'Kedutaan Keamanan',
            ]).' '.fake()->unique()->numberBetween(1, 9999),
        ];
    }
}
