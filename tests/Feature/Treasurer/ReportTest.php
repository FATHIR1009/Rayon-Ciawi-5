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
        $student = Student::factory()->create([
            'name' => 'Ahmad Syarif',
            'nis' => '12209001',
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
            ->get(route('treasurer.reports.index'))
            ->assertOk()
            ->assertSee('Rekap & Laporan Keuangan')
            ->assertSee('Ahmad Syarif');
    }

    public function test_treasurer_can_export_report_as_csv(): void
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
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $csv = $response->streamedContent();

        $this->assertStringContainsString('12209002', $csv);
        $this->assertStringContainsString('Siti Fatimah', $csv);
    }

    public function test_student_cannot_view_report(): void
    {
        $student = Student::factory()->create();

        $this->actingAs($student->user)
            ->get(route('treasurer.reports.index'))
            ->assertForbidden();
    }
}
