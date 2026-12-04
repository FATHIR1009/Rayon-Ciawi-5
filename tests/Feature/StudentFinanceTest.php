<?php

namespace Tests\Feature;

use App\Models\CashPayment;
use App\Models\InfaqPayment;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentFinanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_view_own_finance_page(): void
    {
        $student = Student::factory()->create();

        CashPayment::factory()->create([
            'student_id' => $student->id,
            'payment_date' => now()->toDateString(),
        ]);

        InfaqPayment::factory()->create([
            'student_id' => $student->id,
            'payment_date' => now()->toDateString(),
        ]);

        $this->actingAs($student->user)
            ->get(route('student.finance.index'))
            ->assertOk()
            ->assertSee('Keuangan Saya')
            ->assertSee('Riwayat Kas Saya')
            ->assertSee('Riwayat Infaq Saya');
    }

    public function test_student_can_submit_infaq_as_pending(): void
    {
        $student = Student::factory()->create();

        $response = $this->actingAs($student->user)->post(route('student.infaq.store'), [
            'payment_date' => now()->toDateString(),
            'amount_berbagi' => 2000,
            'amount_masjid' => 3000,
        ]);

        $response->assertRedirect(route('student.finance.index'));

        $this->assertDatabaseHas('infaq_payments', [
            'student_id' => $student->id,
            'recorded_by' => $student->user_id,
            'amount_berbagi' => 2000,
            'amount_masjid' => 3000,
            'status' => InfaqPayment::STATUS_PENDING,
        ]);
    }

    public function test_infaq_submission_requires_at_least_one_amount(): void
    {
        $student = Student::factory()->create();

        $response = $this->actingAs($student->user)
            ->from(route('student.finance.index'))
            ->post(route('student.infaq.store'), [
                'payment_date' => now()->toDateString(),
                'amount_berbagi' => 0,
                'amount_masjid' => 0,
            ]);

        $response->assertRedirect(route('student.finance.index'));
        $response->assertSessionHasErrors('amount_berbagi');
        $this->assertSame(0, InfaqPayment::count());
    }

    public function test_student_cannot_submit_two_infaq_reports_for_the_same_date(): void
    {
        $student = Student::factory()->create();

        InfaqPayment::factory()->pending()->create([
            'student_id' => $student->id,
            'payment_date' => now()->toDateString(),
        ]);

        $response = $this->actingAs($student->user)
            ->from(route('student.finance.index'))
            ->post(route('student.infaq.store'), [
                'payment_date' => now()->toDateString(),
                'amount_berbagi' => 2000,
            ]);

        $response->assertSessionHasErrors('payment_date');
        $this->assertSame(1, InfaqPayment::count());
    }

    public function test_student_can_edit_and_delete_pending_infaq(): void
    {
        $student = Student::factory()->create();

        $infaq = InfaqPayment::factory()->pending()->create([
            'student_id' => $student->id,
            'payment_date' => now()->toDateString(),
            'amount_berbagi' => 1000,
            'amount_masjid' => 0,
        ]);

        $this->actingAs($student->user)
            ->put(route('student.infaq.update', $infaq), [
                'payment_date' => now()->toDateString(),
                'amount_berbagi' => 2500,
                'amount_masjid' => 1500,
            ])
            ->assertRedirect(route('student.finance.index'));

        $this->assertDatabaseHas('infaq_payments', [
            'id' => $infaq->id,
            'amount_berbagi' => 2500,
            'amount_masjid' => 1500,
            'status' => InfaqPayment::STATUS_PENDING,
        ]);

        $this->actingAs($student->user)
            ->delete(route('student.infaq.destroy', $infaq))
            ->assertRedirect(route('student.finance.index'));

        $this->assertDatabaseMissing('infaq_payments', ['id' => $infaq->id]);
    }

    public function test_verified_infaq_cannot_be_edited_or_deleted_by_student(): void
    {
        $student = Student::factory()->create();

        $infaq = InfaqPayment::factory()->create([
            'student_id' => $student->id,
            'payment_date' => now()->toDateString(),
        ]);

        $this->actingAs($student->user)
            ->put(route('student.infaq.update', $infaq), [
                'payment_date' => now()->toDateString(),
                'amount_berbagi' => 2500,
            ])
            ->assertForbidden();

        $this->actingAs($student->user)
            ->delete(route('student.infaq.destroy', $infaq))
            ->assertForbidden();
    }

    public function test_student_cannot_modify_another_students_infaq(): void
    {
        $student = Student::factory()->create();
        $other = Student::factory()->create();

        $infaq = InfaqPayment::factory()->pending()->create([
            'student_id' => $other->id,
            'payment_date' => now()->toDateString(),
        ]);

        $this->actingAs($student->user)
            ->put(route('student.infaq.update', $infaq), [
                'payment_date' => now()->toDateString(),
                'amount_berbagi' => 2500,
            ])
            ->assertForbidden();

        $this->actingAs($student->user)
            ->delete(route('student.infaq.destroy', $infaq))
            ->assertForbidden();
    }

    public function test_finance_totals_only_count_verified_infaq(): void
    {
        $student = Student::factory()->create();

        CashPayment::factory()->create([
            'student_id' => $student->id,
            'amount' => 5000,
            'week_number' => 1,
            'status' => CashPayment::STATUS_PAID,
            'payment_date' => now()->toDateString(),
        ]);

        CashPayment::factory()->create([
            'student_id' => $student->id,
            'amount' => 5000,
            'week_number' => 2,
            'status' => CashPayment::STATUS_UNPAID,
            'payment_date' => now()->toDateString(),
        ]);

        InfaqPayment::factory()->create([
            'student_id' => $student->id,
            'amount_berbagi' => 2000,
            'amount_masjid' => 1000,
            'payment_date' => now()->toDateString(),
        ]);

        InfaqPayment::factory()->pending()->create([
            'student_id' => $student->id,
            'amount_berbagi' => 5000,
            'amount_masjid' => 5000,
            'payment_date' => now()->subDay()->toDateString(),
        ]);

        $this->actingAs($student->user)
            ->get(route('student.finance.index'))
            ->assertViewHas('totals', fn (array $totals): bool => $totals['cash_paid'] === 5000.0
                && $totals['cash_unpaid'] === 5000.0
                && $totals['infaq_verified'] === 3000.0
                && $totals['infaq_pending'] === 1);
    }

    public function test_treasurer_can_access_student_finance_page(): void
    {
        $treasurer = User::factory()->create(['role' => User::ROLE_TREASURER]);
        Student::factory()->create(['user_id' => $treasurer->id]);

        $this->actingAs($treasurer)
            ->get(route('student.finance.index'))
            ->assertOk()
            ->assertSee('Keuangan Saya');
    }

    public function test_admin_cannot_access_student_finance_page(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)
            ->get(route('student.finance.index'))
            ->assertForbidden();
    }
}
