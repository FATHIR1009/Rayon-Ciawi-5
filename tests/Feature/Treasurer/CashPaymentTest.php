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

    public function test_cash_page_renders_payment_datatable(): void
    {
        Student::factory()->create();

        $this->actingAs($this->treasurer())
            ->get(route('treasurer.cash.index'))
            ->assertOk()
            ->assertSee('id="cash-payments-table"', false)
            ->assertSee('data-datatable', false);
    }

    public function test_treasurer_can_fetch_payment_datatable(): void
    {
        $student = Student::factory()->create(['name' => 'Ahmad Syarif']);

        CashPayment::factory()->create([
            'student_id' => $student->id,
            'academic_year' => AcademicYear::current(),
            'week_number' => 4,
            'amount' => 5000,
            'payment_date' => '2026-09-10',
            'status' => CashPayment::STATUS_PAID,
        ]);

        $this->actingAs($this->treasurer())
            ->getJson(route('treasurer.cash.data.payments', [
                'draw' => 1,
                'start' => 0,
                'length' => 10,
                'year' => AcademicYear::current(),
                'week' => 4,
            ]))
            ->assertOk()
            ->assertJsonStructure(['draw', 'recordsTotal', 'recordsFiltered', 'data'])
            ->assertJsonFragment([
                'student_name' => 'Ahmad Syarif',
                'payment_date_label' => '10/09/2026',
                'amount_label' => 'Rp 5.000',
            ])
            ->assertSee('Lunas');
    }

    public function test_payment_datatable_filters_by_week_and_status(): void
    {
        CashPayment::factory()->create([
            'student_id' => Student::factory()->create(['name' => 'Siswa Lunas'])->id,
            'academic_year' => AcademicYear::current(),
            'week_number' => 3,
            'status' => CashPayment::STATUS_PAID,
        ]);

        CashPayment::factory()->unpaid()->create([
            'student_id' => Student::factory()->create(['name' => 'Siswa Lain'])->id,
            'academic_year' => AcademicYear::current(),
            'week_number' => 5,
        ]);

        $this->actingAs($this->treasurer())
            ->getJson(route('treasurer.cash.data.payments', [
                'draw' => 1,
                'start' => 0,
                'length' => 10,
                'year' => AcademicYear::current(),
                'week' => 3,
                'status' => CashPayment::STATUS_PAID,
            ]))
            ->assertOk()
            ->assertJsonFragment(['student_name' => 'Siswa Lunas'])
            ->assertJsonMissing(['student_name' => 'Siswa Lain']);
    }

    public function test_payment_datatable_only_contains_selected_academic_year(): void
    {
        CashPayment::factory()->create([
            'student_id' => Student::factory()->create(['name' => 'Siswa Tahun Ini'])->id,
            'academic_year' => AcademicYear::current(),
        ]);

        CashPayment::factory()->create([
            'student_id' => Student::factory()->create(['name' => 'Siswa Tahun Lalu'])->id,
            'academic_year' => '2025/2026',
        ]);

        $this->actingAs($this->treasurer())
            ->getJson(route('treasurer.cash.data.payments', [
                'draw' => 1,
                'start' => 0,
                'length' => 10,
                'year' => AcademicYear::current(),
            ]))
            ->assertOk()
            ->assertJsonFragment(['student_name' => 'Siswa Tahun Ini'])
            ->assertJsonMissing(['student_name' => 'Siswa Tahun Lalu']);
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

        $this->actingAs($admin)
            ->getJson(route('treasurer.cash.data.payments', ['draw' => 1, 'start' => 0, 'length' => 10]))
            ->assertForbidden();
    }
}
