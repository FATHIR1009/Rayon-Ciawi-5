<?php

namespace Tests\Feature\Treasurer;

use App\Models\CashPayment;
use App\Models\Student;
use App\Models\User;
use App\Support\AcademicYear;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CashPaymentTest extends TestCase
{
    use RefreshDatabase;

    private function treasurer(): User
    {
        return User::factory()->create(['role' => User::ROLE_TREASURER]);
    }

    public function test_treasurer_can_view_cash_page(): void
    {
        Student::factory()->count(2)->create();

        $this->actingAs($this->treasurer())
            ->get(route('treasurer.cash.index'))
            ->assertOk()
            ->assertSee('Input Pembayaran Kas');
    }

    public function test_treasurer_can_store_payments_for_multiple_students(): void
    {
        $students = Student::factory()->count(3)->create();

        $response = $this->actingAs($this->treasurer())->post(route('treasurer.cash.store'), [
            'academic_year' => AcademicYear::current(),
            'week_number' => 4,
            'payment_date' => now()->toDateString(),
            'amount' => 5000,
            'status' => CashPayment::STATUS_PAID,
            'student_ids' => $students->pluck('id')->all(),
        ]);

        $response->assertRedirect();

        $this->assertSame(3, CashPayment::count());
        $this->assertSame(5000.0, (float) CashPayment::first()->amount);
    }

    public function test_storing_the_same_week_updates_existing_record(): void
    {
        $treasurer = $this->treasurer();
        $student = Student::factory()->create();

        $payload = [
            'academic_year' => AcademicYear::current(),
            'week_number' => 2,
            'payment_date' => now()->toDateString(),
            'amount' => 5000,
            'status' => CashPayment::STATUS_UNPAID,
            'student_ids' => [$student->id],
        ];

        $this->actingAs($treasurer)->post(route('treasurer.cash.store'), $payload);

        $this->actingAs($treasurer)->post(route('treasurer.cash.store'), array_merge($payload, [
            'amount' => 7500,
            'status' => CashPayment::STATUS_PAID,
        ]));

        $this->assertSame(1, CashPayment::where('student_id', $student->id)->count());

        $payment = CashPayment::where('student_id', $student->id)->first();

        $this->assertSame(7500.0, (float) $payment->amount);
        $this->assertSame(CashPayment::STATUS_PAID, $payment->status);
    }

    public function test_student_ids_are_required(): void
    {
        $response = $this->actingAs($this->treasurer())->post(route('treasurer.cash.store'), [
            'academic_year' => AcademicYear::current(),
            'week_number' => 1,
            'payment_date' => now()->toDateString(),
            'amount' => 5000,
            'status' => CashPayment::STATUS_PAID,
        ]);

        $response->assertSessionHasErrors('student_ids');
        $this->assertSame(0, CashPayment::count());
    }

    public function test_treasurer_can_delete_payment(): void
    {
        $payment = CashPayment::factory()->create();

        $this->actingAs($this->treasurer())
            ->delete(route('treasurer.cash.destroy', $payment))
            ->assertRedirect();

        $this->assertDatabaseMissing('cash_payments', ['id' => $payment->id]);
    }

    public function test_admin_cannot_access_cash_page(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)
            ->get(route('treasurer.cash.index'))
            ->assertForbidden();
    }
}
