<?php

namespace Database\Factories;

use App\Models\Position;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Student>
 */
class StudentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'position_id' => null,
            'nis' => fake()->unique()->numerify('1220####'),
            'name' => fake()->name(),
            'class' => fake()->randomElement(['X PPLG 1', 'XI PPLG 1', 'XII PPLG 1', 'XI TJKT 1']),
            'avatar' => null,
            'bio' => 'Siswa Rayon Ciawi 5',
        ];
    }

    /**
     * Attach the student to a position.
     */
    public function withPosition(?Position $position = null): static
    {
        return $this->state(fn () => [
            'position_id' => $position?->id ?? Position::factory(),
        ]);
    }
}
