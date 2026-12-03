<?php

namespace Tests\Feature\Admin;

use App\Models\CashPayment;
use App\Models\InfaqPayment;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class FinanceTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_ADMIN]);
    }

    public function test_admin_can_view_finance_read_only_page(): void
    {
        $student = Student::factory()->create(['name' => 'Ahmad Syarif']);

        CashPayment::factory()->create([
            'student_id' => $student->id,
            'payment_date' => now()->toDateString(),
            'amount' => 5000,
        ]);

        InfaqPayment::factory()->create([
            'student_id' => $student->id,
            'payment_date' => now()->toDateString(),
            'amount_berbagi' => 2000,
            'amount_masjid' => 1000,
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.finance.index'))
            ->assertOk()
            ->assertSee('Keuangan Rayon')
            ->assertSee('Riwayat Kas Mingguan')
            ->assertSee('Riwayat Infaq Jumat')
            ->assertSee('Ahmad Syarif')
            ->assertSee('Hanya Lihat')
            ->assertSee('Ekspor Excel');
    }

    public function test_admin_finance_totals_exclude_pending_infaq(): void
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

        $this->actingAs($this->admin())
            ->get(route('admin.finance.index'))
            ->assertViewHas('totals', fn (array $totals): bool => $totals['infaq'] === 3000.0);
    }

    public function test_treasurer_cannot_access_admin_finance_page(): void
    {
        $treasurer = User::factory()->create(['role' => User::ROLE_TREASURER]);

        $this->actingAs($treasurer)
            ->get(route('admin.finance.index'))
            ->assertForbidden();
    }

    public function test_student_cannot_access_admin_finance_page(): void
    {
        $student = Student::factory()->create();

        $this->actingAs($student->user)
            ->get(route('admin.finance.index'))
            ->assertForbidden();
    }

    public function test_admin_finance_page_shows_student_recap(): void
    {
        $student = Student::factory()->create(['name' => 'Ahmad Syarif']);

        CashPayment::factory()->unpaid()->create([
            'student_id' => $student->id,
            'payment_date' => now()->toDateString(),
            'amount' => 7500,
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.finance.index'))
            ->assertOk()
            ->assertSee('Rekap Tunggakan per Siswa')
            ->assertSee('Ahmad Syarif')
            ->assertSee('Rp 7.500')
            ->assertSee('1 siswa menunggak');
    }

    public function test_admin_finance_recap_respects_class_filter(): void
    {
        Student::factory()->create(['name' => 'Ahmad Syarif', 'class' => 'X RPL 1']);
        Student::factory()->create(['name' => 'Budi Santoso', 'class' => 'X RPL 2']);

        $this->actingAs($this->admin())
            ->get(route('admin.finance.index', ['class' => 'X RPL 1']))
            ->assertOk()
            ->assertSee('Ahmad Syarif')
            ->assertDontSee('Budi Santoso');
    }

    public function test_admin_finance_recap_hides_cash_columns_for_infaq_report(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.finance.index', ['type' => 'infaq']))
            ->assertOk()
            ->assertSee('Rekap Tunggakan per Siswa')
            ->assertSee('Infaq Berbagi')
            ->assertDontSee('Kas Lunas');
    }

    public function test_admin_can_export_finance_report_as_xlsx(): void
    {
        $student = Student::factory()->create(['name' => 'Siti Fatimah']);

        CashPayment::factory()->create([
            'student_id' => $student->id,
            'payment_date' => now()->toDateString(),
        ]);

        $response = $this->actingAs($this->admin())
            ->get(route('admin.finance.export'));

        $response->assertOk();
        $response->assertHeader(
            'content-type',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        );
        $this->assertStringContainsString('.xlsx', (string) $response->headers->get('content-disposition'));

        // An XLSX file is a ZIP archive, so it must start with the PK signature.
        $this->assertStringStartsWith('PK', $response->streamedContent());
    }

    public function test_admin_export_respects_class_and_type_filters(): void
    {
        $included = Student::factory()->create(['name' => 'Ahmad Syarif', 'class' => 'X RPL 1']);
        $excluded = Student::factory()->create(['name' => 'Budi Santoso', 'class' => 'X RPL 2']);

        CashPayment::factory()->create([
            'student_id' => $included->id,
            'payment_date' => now()->toDateString(),
        ]);
        CashPayment::factory()->create([
            'student_id' => $excluded->id,
            'payment_date' => now()->toDateString(),
        ]);

        $response = $this->actingAs($this->admin())
            ->get(route('admin.finance.export', [
                'class' => 'X RPL 1',
                'type' => 'kas',
            ]));

        $response->assertOk();

        $rows = $this->spreadsheetRows($response);
        $names = array_column($rows, 1);

        $this->assertContains('Ahmad Syarif', $names);
        $this->assertNotContains('Budi Santoso', $names);
        $this->assertContains('Kas Lunas', $rows[0]);
        $this->assertNotContains('Infaq Berbagi', $rows[0]);
    }

    public function test_treasurer_cannot_export_admin_finance_report(): void
    {
        $treasurer = User::factory()->create(['role' => User::ROLE_TREASURER]);

        $this->actingAs($treasurer)
            ->get(route('admin.finance.export'))
            ->assertForbidden();
    }

    public function test_student_cannot_export_admin_finance_report(): void
    {
        $student = Student::factory()->create();

        $this->actingAs($student->user)
            ->get(route('admin.finance.export'))
            ->assertForbidden();
    }

    /**
     * Read the rows of the first sheet from a streamed XLSX response.
     *
     * @return array<int, array<int, mixed>>
     */
    private function spreadsheetRows(TestResponse $response): array
    {
        $path = tempnam(sys_get_temp_dir(), 'rekap-');

        file_put_contents($path, $response->streamedContent());

        $rows = IOFactory::load($path)->getActiveSheet()->toArray();

        unlink($path);

        return $rows;
    }
}
