<?php

namespace Tests\Feature\Admin;

use App\Models\CashPayment;
use App\Models\InfaqPayment;
use App\Models\Student;
use App\Models\User;
use App\Support\FinanceRecap;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
        $this->actingAs($this->admin())
            ->get(route('admin.finance.index'))
            ->assertOk()
            ->assertSee('Keuangan Rayon')
            ->assertSee('Riwayat Kas Mingguan')
            ->assertSee('Riwayat Infaq Jumat')
            ->assertSee('Hanya Lihat')
            ->assertSee('Ekspor PDF')
            ->assertSee('id="admin-finance-recap-table"', false)
            ->assertSee('id="admin-finance-cash-table"', false)
            ->assertSee('id="admin-finance-infaq-table"', false)
            ->assertSee('data-datatable', false);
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

    public function test_non_admin_cannot_fetch_finance_datatables(): void
    {
        $treasurer = User::factory()->create(['role' => User::ROLE_TREASURER]);

        foreach (['admin.finance.data.recap', 'admin.finance.data.cash', 'admin.finance.data.infaq'] as $route) {
            $this->actingAs($treasurer)
                ->getJson(route($route, ['draw' => 1, 'start' => 0, 'length' => 10]))
                ->assertForbidden();
        }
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
            ->assertSee('1 siswa menunggak');
    }

    public function test_admin_can_fetch_recap_datatable(): void
    {
        $student = Student::factory()->create([
            'name' => 'Ahmad Syarif',
            'nis' => '12209001',
            'class' => 'X RPL 1',
        ]);

        CashPayment::factory()->unpaid()->create([
            'student_id' => $student->id,
            'payment_date' => now()->toDateString(),
            'amount' => 7500,
        ]);

        $this->actingAs($this->admin())
            ->getJson(route('admin.finance.data.recap', [
                'draw' => 1,
                'start' => 0,
                'length' => 10,
            ]))
            ->assertOk()
            ->assertJsonStructure(['draw', 'recordsTotal', 'recordsFiltered', 'data'])
            ->assertJsonFragment([
                'nis' => '12209001',
                'name' => 'Ahmad Syarif',
            ])
            ->assertSee('Rp 7.500');
    }

    public function test_admin_can_fetch_cash_datatable(): void
    {
        $student = Student::factory()->create(['name' => 'Ahmad Syarif']);

        CashPayment::factory()->create([
            'student_id' => $student->id,
            'payment_date' => now()->toDateString(),
            'amount' => 5000,
            'week_number' => 4,
            'status' => CashPayment::STATUS_PAID,
        ]);

        $this->actingAs($this->admin())
            ->getJson(route('admin.finance.data.cash', [
                'draw' => 1,
                'start' => 0,
                'length' => 10,
            ]))
            ->assertOk()
            ->assertJsonStructure(['draw', 'recordsTotal', 'recordsFiltered', 'data'])
            ->assertJsonFragment([
                'week_label' => 'Minggu 4',
                'amount_label' => 'Rp 5.000',
            ])
            ->assertSee('Ahmad Syarif')
            ->assertSee('Lunas');
    }

    public function test_admin_can_fetch_infaq_datatable(): void
    {
        $student = Student::factory()->create(['name' => 'Ahmad Syarif']);

        InfaqPayment::factory()->create([
            'student_id' => $student->id,
            'payment_date' => now()->toDateString(),
            'amount_berbagi' => 2000,
            'amount_masjid' => 1000,
            'status' => InfaqPayment::STATUS_VERIFIED,
        ]);

        $this->actingAs($this->admin())
            ->getJson(route('admin.finance.data.infaq', [
                'draw' => 1,
                'start' => 0,
                'length' => 10,
            ]))
            ->assertOk()
            ->assertJsonStructure(['draw', 'recordsTotal', 'recordsFiltered', 'data'])
            ->assertJsonFragment([
                'amount_berbagi_label' => 'Rp 2.000',
                'amount_masjid_label' => 'Rp 1.000',
                'amount_total_label' => 'Rp 3.000',
            ])
            ->assertSee('Ahmad Syarif')
            ->assertSee('Terverifikasi');
    }

    public function test_admin_finance_recap_respects_class_filter(): void
    {
        Student::factory()->create(['name' => 'Ahmad Syarif', 'class' => 'X RPL 1']);
        Student::factory()->create(['name' => 'Budi Santoso', 'class' => 'X RPL 2']);

        $this->actingAs($this->admin())
            ->getJson(route('admin.finance.data.recap', [
                'draw' => 1,
                'start' => 0,
                'length' => 10,
                'class' => 'X RPL 1',
            ]))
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

    public function test_admin_can_export_finance_report_as_pdf(): void
    {
        $student = Student::factory()->create(['name' => 'Siti Fatimah']);

        CashPayment::factory()->create([
            'student_id' => $student->id,
            'payment_date' => now()->toDateString(),
        ]);

        $response = $this->actingAs($this->admin())
            ->get(route('admin.finance.export-pdf'));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsString('.pdf', (string) $response->headers->get('content-disposition'));

        // A PDF file must start with the %PDF signature.
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_admin_pdf_view_respects_class_and_type_filters(): void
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

        $filters = [
            'from' => now()->startOfMonth()->toDateString(),
            'to' => now()->toDateString(),
            'class' => 'X RPL 1',
            'type' => 'kas',
            'q' => '',
        ];

        $this->view('admin.finance.pdf', [
            'students' => FinanceRecap::students($filters)->get(),
            'filters' => $filters,
        ])
            ->assertSee('Ahmad Syarif')
            ->assertDontSee('Budi Santoso')
            ->assertSee('Kas Lunas')
            ->assertDontSee('Infaq Berbagi');
    }

    public function test_treasurer_cannot_export_admin_finance_report(): void
    {
        $treasurer = User::factory()->create(['role' => User::ROLE_TREASURER]);

        $this->actingAs($treasurer)
            ->get(route('admin.finance.export-pdf'))
            ->assertForbidden();
    }

    public function test_student_cannot_export_admin_finance_report(): void
    {
        $student = Student::factory()->create();

        $this->actingAs($student->user)
            ->get(route('admin.finance.export-pdf'))
            ->assertForbidden();
    }
}
