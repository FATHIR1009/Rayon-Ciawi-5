<?php

namespace Database\Factories;

use App\Models\CashExpense;
use App\Support\AcademicYear;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CashExpense>
 */
class CashExpenseFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'recorded_by' => null,
            'title' => 'Pembelian '.fake()->randomElement(['sapu', 'tempat sampah', 'sabun', 'tisu']),
            'amount' => fake()->numberBetween(1, 20) * 1000,
            'expense_date' => now()->toDateString(),
            'academic_year' => AcademicYear::current(),
        ];
    }
}
