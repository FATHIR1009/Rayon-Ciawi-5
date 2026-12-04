<?php

namespace Database\Factories;

use App\Models\PicketAttendance;
use App\Models\Schedule;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PicketAttendance>
 */
class PicketAttendanceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'schedule_id' => Schedule::factory()->rayon(),
            'student_id' => Student::factory(),
            'report_date' => fake()->date(),
            'is_present' => fake()->boolean(),
            'reported_by' => null,
        ];
    }
}
