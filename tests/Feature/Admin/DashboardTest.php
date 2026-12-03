<?php

namespace Tests\Feature\Admin;

use App\Models\CashPayment;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dashboard_counts_students_with_unpaid_cash(): void
    {
        $paid = Student::factory()->create();
        $unpaid = Student::factory()->create();

        CashPayment::factory()->create([
            'student_id' => $paid->id,
            'status' => CashPayment::STATUS_PAID,
        ]);
        CashPayment::factory()->unpaid()->create([
            'student_id' => $unpaid->id,
        ]);

        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]))
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('stats', fn (array $stats): bool => $stats['unpaid_students'] === 1)
            ->assertSee('Siswa Menunggak')
            ->assertSee('Lihat Rekap');
    }
}
