<?php

namespace Tests\Feature\Treasurer;

use App\Models\InfaqPayment;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InfaqPaymentTest extends TestCase
{
    use RefreshDatabase;

    private function treasurer(): User
    {
        return User::factory()->create(['role' => User::ROLE_TREASURER]);
    }

    public function test_treasurer_can_view_infaq_page(): void
    {
        Student::factory()->create();

        $this->actingAs($this->treasurer())
            ->get(route('treasurer.infaq.index'))
            ->assertOk()
            ->assertSee('Riwayat Infaq')
            ->assertSee('id="infaq-payments-table"', false)
            ->assertSee('data-datatable', false);
    }

    public function test_treasurer_can_fetch_infaq_datatable(): void
    {
        $student = Student::factory()->create(['name' => 'Ahmad Syarif']);

        InfaqPayment::factory()->create([
            'student_id' => $student->id,
            'amount_berbagi' => 2000,
            'amount_masjid' => 3000,
            'payment_date' => '2026-09-10',
            'status' => InfaqPayment::STATUS_VERIFIED,
        ]);

        $this->actingAs($this->treasurer())
            ->getJson(route('treasurer.infaq.data', [
                'draw' => 1,
                'start' => 0,
                'length' => 10,
                'month' => '2026-09',
            ]))
            ->assertOk()
            ->assertJsonStructure(['draw', 'recordsTotal', 'recordsFiltered', 'data'])
            ->assertJsonFragment([
                'student_name' => 'Ahmad Syarif',
                'payment_date_label' => '10/09/2026',
                'amount_berbagi_label' => 'Rp 2.000',
                'amount_masjid_label' => 'Rp 3.000',
            ])
            ->assertSee('Terverifikasi');
    }

    public function test_treasurer_can_store_infaq(): void
    {
        $student = Student::factory()->create();
        $treasurer = $this->treasurer();

        $response = $this->actingAs($treasurer)->post(route('treasurer.infaq.store'), [
            'student_id' => $student->id,
            'payment_date' => now()->toDateString(),
            'amount_berbagi' => 2000,
            'amount_masjid' => 3000,
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('infaq_payments', [
            'student_id' => $student->id,
            'amount_berbagi' => 2000,
            'amount_masjid' => 3000,
            'status' => InfaqPayment::STATUS_VERIFIED,
            'verified_by' => $treasurer->id,
        ]);
    }

    public function test_treasurer_can_verify_pending_infaq_with_one_click(): void
    {
        $treasurer = $this->treasurer();
        $infaq = InfaqPayment::factory()->pending()->create();

        $this->actingAs($treasurer)
            ->patch(route('treasurer.infaq.verify', $infaq))
            ->assertRedirect();

        $this->assertDatabaseHas('infaq_payments', [
            'id' => $infaq->id,
            'status' => InfaqPayment::STATUS_VERIFIED,
            'verified_by' => $treasurer->id,
        ]);
        $this->assertNotNull($infaq->fresh()->verified_at);
    }

    public function test_infaq_datatable_shows_pending_reports_and_approve_button(): void
    {
        InfaqPayment::factory()->pending()->create([
            'student_id' => Student::factory()->create(['name' => 'Siswa Menunggu'])->id,
            'payment_date' => '2026-09-10',
        ]);

        $this->actingAs($this->treasurer())
            ->getJson(route('treasurer.infaq.data', [
                'draw' => 1,
                'start' => 0,
                'length' => 10,
                'month' => '2026-09',
                'status' => InfaqPayment::STATUS_PENDING,
            ]))
            ->assertOk()
            ->assertJsonFragment([
                'student_name' => 'Siswa Menunggu',
                'status' => InfaqPayment::STATUS_PENDING,
            ])
            ->assertSee('Pending')
            ->assertSee('Setujui');
    }

    public function test_infaq_datatable_filters_by_month_and_status(): void
    {
        InfaqPayment::factory()->pending()->create([
            'student_id' => Student::factory()->create(['name' => 'Siswa September'])->id,
            'payment_date' => '2026-09-10',
        ]);

        InfaqPayment::factory()->create([
            'student_id' => Student::factory()->create(['name' => 'Siswa Agustus'])->id,
            'payment_date' => '2026-08-10',
            'status' => InfaqPayment::STATUS_VERIFIED,
        ]);

        $this->actingAs($this->treasurer())
            ->getJson(route('treasurer.infaq.data', [
                'draw' => 1,
                'start' => 0,
                'length' => 10,
                'month' => '2026-09',
                'status' => InfaqPayment::STATUS_PENDING,
            ]))
            ->assertOk()
            ->assertJsonFragment(['student_name' => 'Siswa September'])
            ->assertJsonMissing(['student_name' => 'Siswa Agustus']);
    }

    public function test_non_treasurer_cannot_fetch_infaq_datatable(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)
            ->getJson(route('treasurer.infaq.data', ['draw' => 1, 'start' => 0, 'length' => 10]))
            ->assertForbidden();
    }

    public function test_treasurer_cannot_store_duplicate_infaq_for_the_same_date(): void
    {
        $student = Student::factory()->create();

        InfaqPayment::factory()->create([
            'student_id' => $student->id,
            'payment_date' => now()->toDateString(),
        ]);

        $response = $this->actingAs($this->treasurer())
            ->from(route('treasurer.infaq.index'))
            ->post(route('treasurer.infaq.store'), [
                'student_id' => $student->id,
                'payment_date' => now()->toDateString(),
                'amount_berbagi' => 2000,
            ]);

        $response->assertSessionHasErrors('payment_date');
        $this->assertSame(1, InfaqPayment::count());
    }

    public function test_infaq_requires_at_least_one_amount(): void
    {
        $student = Student::factory()->create();

        $response = $this->actingAs($this->treasurer())
            ->from(route('treasurer.infaq.index'))
            ->post(route('treasurer.infaq.store'), [
                'student_id' => $student->id,
                'payment_date' => now()->toDateString(),
                'amount_berbagi' => 0,
                'amount_masjid' => 0,
            ]);

        $response->assertRedirect(route('treasurer.infaq.index'));
        $response->assertSessionHasErrors('amount_berbagi');
        $this->assertSame(0, InfaqPayment::count());
    }

    public function test_treasurer_can_delete_infaq(): void
    {
        $infaq = InfaqPayment::factory()->create();

        $this->actingAs($this->treasurer())
            ->delete(route('treasurer.infaq.destroy', $infaq))
            ->assertRedirect();

        $this->assertDatabaseMissing('infaq_payments', ['id' => $infaq->id]);
    }
}
