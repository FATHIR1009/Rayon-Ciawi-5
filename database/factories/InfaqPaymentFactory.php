<?php

namespace Database\Factories;

use App\Models\InfaqPayment;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InfaqPayment>
 */
class InfaqPaymentFactory extends Factory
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
            'amount_berbagi' => fake()->numberBetween(0, 5) * 500,
            'amount_masjid' => fake()->numberBetween(0, 5) * 500,
            'payment_date' => now()->toDateString(),
            'status' => InfaqPayment::STATUS_VERIFIED,
            'verified_by' => null,
            'verified_at' => null,
        ];
    }

    /**
     * Indicate that the infaq report is still waiting for verification.
     */
    public function pending(): static
    {
        return $this->state(fn (): array => [
            'status' => InfaqPayment::STATUS_PENDING,
            'verified_by' => null,
            'verified_at' => null,
        ]);
    }
}
