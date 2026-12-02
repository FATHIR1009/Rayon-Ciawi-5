<?php

namespace Tests\Feature\Admin;

use App\Models\CashPayment;
use App\Models\InfaqPayment;
use App\Models\Student;
use App\Models\User;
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
            ->assertSee('Hanya Lihat');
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
}
