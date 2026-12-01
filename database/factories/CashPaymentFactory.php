<?php

namespace Database\Factories;

use App\Models\CashPayment;
use App\Models\Student;
use App\Support\AcademicYear;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CashPayment>
 */
class CashPaymentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'student_id' => Student::factory(),
            'recorded_by' => null,
            'amount' => 5000,
            'week_number' => fake()->numberBetween(1, 20),
            'academic_year' => AcademicYear::current(),
            'payment_date' => now()->toDateString(),
            'status' => CashPayment::STATUS_PAID,
        ];
    }

    /**
     * Mark the payment as unpaid.
     */
    public function unpaid(): static
    {
        return $this->state(fn () => [
            'status' => CashPayment::STATUS_UNPAID,
        ]);
    }
}
