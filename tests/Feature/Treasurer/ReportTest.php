<?php

namespace Tests\Feature\Treasurer;

use App\Models\CashPayment;
use App\Models\InfaqPayment;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    private function treasurer(): User
    {
        return User::factory()->create(['role' => User::ROLE_TREASURER]);
    }

    public function test_treasurer_can_view_report(): void
    {
        $this->actingAs($this->treasurer())
            ->get(route('treasurer.reports.index'))
            ->assertOk()
            ->assertSee('Rekap & Laporan Keuangan')
            ->assertSee('id="finance-recap-table"', false)
            ->assertSee('data-datatable', false);
    }

    public function test_treasurer_can_fetch_report_datatable(): void
    {
        $student = Student::factory()->create([
            'name' => 'Ahmad Syarif',
            'nis' => '12209001',
            'class' => 'XII PPLG 1',
        ]);

        CashPayment::factory()->create([
            'student_id' => $student->id,
            'payment_date' => now()->toDateString(),
            'amount' => 5000,
            'status' => CashPayment::STATUS_PAID,
        ]);

        InfaqPayment::factory()->create([
            'student_id' => $student->id,
            'payment_date' => now()->toDateString(),
            'amount_berbagi' => 2000,
            'amount_masjid' => 1000,
        ]);

        $this->actingAs($this->treasurer())
            ->getJson(route('treasurer.reports.data', [
                'draw' => 1,
                'start' => 0,
                'length' => 10,
            ]))
            ->assertOk()
            ->assertJsonStructure(['draw', 'recordsTotal', 'recordsFiltered', 'data'])
            ->assertSee('Ahmad Syarif')
            ->assertJsonFragment([
                'cash_paid_label' => 'Rp 5.000',
                'weeks_paid_label' => '1 minggu',
                'infaq_total_label' => 'Rp 3.000',
            ]);
    }

    public function test_treasurer_can_export_report_as_xlsx(): void
    {
        $student = Student::factory()->create([
            'name' => 'Siti Fatimah',
            'nis' => '12209002',
        ]);

        CashPayment::factory()->create([
            'student_id' => $student->id,
            'payment_date' => now()->toDateString(),
        ]);

        $response = $this->actingAs($this->treasurer())
            ->get(route('treasurer.reports.export'));

        $response->assertOk();
        $response->assertHeader(
            'content-type',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        );
        $this->assertStringContainsString('.xlsx', (string) $response->headers->get('content-disposition'));

        // An XLSX file is a ZIP archive, so it must start with the PK signature.
        $this->assertStringStartsWith('PK', $response->streamedContent());
    }

    public function test_report_can_filter_by_transaction_type(): void
    {
        $student = Student::factory()->create(['name' => 'Ahmad Syarif']);

        CashPayment::factory()->create([
            'student_id' => $student->id,
            'payment_date' => now()->toDateString(),
        ]);

        $this->actingAs($this->treasurer())
            ->get(route('treasurer.reports.index', ['type' => 'infaq']))
            ->assertOk()
            ->assertSee('Infaq Berbagi')
            ->assertDontSee('Kas Lunas');
    }

    public function test_report_can_search_students(): void
    {
        Student::factory()->create(['name' => 'Ahmad Syarif']);
        Student::factory()->create(['name' => 'Budi Santoso']);

        $this->actingAs($this->treasurer())
            ->getJson(route('treasurer.reports.data', [
                'draw' => 1,
                'start' => 0,
                'length' => 10,
                'q' => 'Budi',
            ]))
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertDontSee('Ahmad Syarif');
    }

    public function test_non_treasurer_cannot_fetch_report_datatable(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)
            ->getJson(route('treasurer.reports.data', ['draw' => 1, 'start' => 0, 'length' => 10]))
            ->assertForbidden();
    }

    public function test_report_totals_exclude_pending_infaq(): void
    {
        InfaqPayment::factory()->create([
            'amount_berbagi' => 2000,
            'amount_masjid' => 1000,
            'payment_date' => now()->toDateString(),
        ]);

        InfaqPayment::factory()->pending()->create([
            'amount_berbagi' => 5000,
            'amount_masjid' => 5000,
            'payment_date' => now()->toDateString(),
        ]);

        $this->actingAs($this->treasurer())
            ->get(route('treasurer.reports.index'))
            ->assertViewHas('totals', fn (array $totals): bool => $totals['infaq_berbagi'] === 2000.0
                && $totals['infaq_masjid'] === 1000.0);
    }

    public function test_student_cannot_view_report(): void
    {
        $student = Student::factory()->create();

        $this->actingAs($student->user)
            ->get(route('treasurer.reports.index'))
            ->assertForbidden();
    }
}
