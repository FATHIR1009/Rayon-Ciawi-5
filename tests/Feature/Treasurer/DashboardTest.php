<?php

namespace Tests\Feature\Treasurer;

use App\Models\CashPayment;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_treasurer_dashboard_shows_cash_chart(): void
    {
        $student = Student::factory()->create();

        CashPayment::factory()->create([
            'student_id' => $student->id,
            'payment_date' => now()->toDateString(),
            'amount' => 5000,
            'status' => CashPayment::STATUS_PAID,
        ]);

        $this->actingAs(User::factory()->create(['role' => User::ROLE_TREASURER]))
            ->get(route('treasurer.dashboard'))
            ->assertOk()
            ->assertSee('Grafik Kas 6 Bulan Terakhir')
            ->assertSee('Kas Lunas')
            ->assertSee('Tunggakan');
    }
}
