<?php

namespace Tests\Feature\Treasurer;

use App\Models\CashExpense;
use App\Models\CashPayment;
use App\Models\Student;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CashExpenseTest extends TestCase
{
    use RefreshDatabase;

    private function treasurer(): User
    {
        return User::factory()->create(['role' => User::ROLE_TREASURER]);
    }

    public function test_treasurer_can_view_cash_recap_and_expense_form(): void
    {
        Student::factory()->create();

        $this->actingAs($this->treasurer())
            ->get(route('treasurer.cash.index'))
            ->assertOk()
            ->assertSee('Rekap Pemasukan & Pengeluaran')
            ->assertSee('Pengeluaran Kas')
            ->assertSee('Simpan Pengeluaran');
    }

    public function test_treasurer_can_store_expense(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-09-15 09:00', 'Asia/Jakarta'));

        $response = $this->actingAs($this->treasurer())->post(route('treasurer.cash-expenses.store'), [
            'title' => 'Beli sapu',
            'amount' => 15000,
            'expense_date' => '2026-09-10',
        ]);

        $response->assertRedirect(route('treasurer.cash.index', ['year' => '2026/2027']));

        $this->assertDatabaseHas('cash_expenses', [
            'title' => 'Beli sapu',
            'academic_year' => '2026/2027',
        ]);
    }

    public function test_expense_amount_input_accepts_regular_rupiah_values(): void
    {
        $this->actingAs($this->treasurer())
            ->get(route('treasurer.cash.index'))
            ->assertOk()
            ->assertSee('name="amount" min="1" step="1"', false);
    }

    public function test_expense_requires_title_and_amount(): void
    {
        $response = $this->actingAs($this->treasurer())->post(route('treasurer.cash-expenses.store'), [
            'expense_date' => '2026-09-10',
        ]);

        $response->assertSessionHasErrors(['title', 'amount']);
        $this->assertSame(0, CashExpense::count());
    }

    public function test_treasurer_can_delete_expense(): void
    {
        $expense = CashExpense::factory()->create();

        $this->actingAs($this->treasurer())
            ->delete(route('treasurer.cash-expenses.destroy', $expense))
            ->assertRedirect();

        $this->assertDatabaseMissing('cash_expenses', ['id' => $expense->id]);
    }

    public function test_student_cannot_store_expense(): void
    {
        $student = Student::factory()->create();

        $this->actingAs($student->user)
            ->post(route('treasurer.cash-expenses.store'), [
                'title' => 'Beli sapu',
                'amount' => 15000,
                'expense_date' => now()->toDateString(),
            ])
            ->assertForbidden();

        $this->assertSame(0, CashExpense::count());
    }

    public function test_monthly_recap_sums_paid_income_and_expenses(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-09-15 09:00', 'Asia/Jakarta'));

        $student = Student::factory()->create();

        // Pemasukan kas lunas pada September 2026.
        CashPayment::factory()->create([
            'student_id' => $student->id,
            'payment_date' => '2026-09-01',
            'academic_year' => '2026/2027',
            'week_number' => 5,
            'amount' => 5000,
            'status' => CashPayment::STATUS_PAID,
        ]);

        // Tunggakan tidak boleh dihitung sebagai pemasukan.
        CashPayment::factory()->unpaid()->create([
            'student_id' => $student->id,
            'payment_date' => '2026-09-08',
            'academic_year' => '2026/2027',
            'week_number' => 6,
            'amount' => 5000,
        ]);

        CashExpense::factory()->create([
            'expense_date' => '2026-09-10',
            'academic_year' => '2026/2027',
            'amount' => 2000,
        ]);

        // Data tahun ajaran lain tidak boleh ikut terhitung.
        CashExpense::factory()->create([
            'expense_date' => '2025-09-10',
            'academic_year' => '2025/2026',
            'amount' => 9000,
        ]);

        $this->actingAs($this->treasurer())
            ->get(route('treasurer.cash.index', ['year' => '2026/2027']))
            ->assertOk()
            ->assertViewHas('monthlyRecap', function (array $recap): bool {
                $september = collect($recap['months'])->firstWhere('label', 'September 2026');

                return $september !== null
                    && $september['income'] === 5000.0
                    && $september['expense'] === 2000.0
                    && $september['balance'] === 3000.0
                    && $recap['income'] === 5000.0
                    && $recap['expense'] === 2000.0
                    && $recap['balance'] === 3000.0;
            });
    }
}
