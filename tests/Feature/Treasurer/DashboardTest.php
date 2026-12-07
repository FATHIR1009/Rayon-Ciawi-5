<?php

namespace Tests\Feature\Treasurer;

use App\Models\CashPayment;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\User;
use Carbon\CarbonImmutable;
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

    public function test_treasurer_dashboard_shows_personal_schedule_with_dates(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-05 09:00', 'Asia/Jakarta'));

        $user = User::factory()->create(['role' => User::ROLE_TREASURER]);
        $student = Student::factory()->create(['user_id' => $user->id]);
        $schedule = Schedule::factory()->rayon()->create(['day' => 'Senin']);
        $schedule->students()->attach($student->id, ['position' => 1]);

        $this->actingAs($user)
            ->get(route('treasurer.dashboard'))
            ->assertOk()
            ->assertSee('Jadwal Piket Saya')
            ->assertSee('Senin')
            ->assertSee('7 Desember 2026')
            ->assertSee('Pel');
    }

    public function test_treasurer_dashboard_separates_rayon_and_bathroom_schedules(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-05 09:00', 'Asia/Jakarta'));

        $user = User::factory()->create(['role' => User::ROLE_TREASURER]);
        $student = Student::factory()->create(['user_id' => $user->id]);

        $rayon = Schedule::factory()->rayon()->create(['day' => 'Rabu']);
        $rayon->students()->attach($student->id, ['position' => 3]);

        $bathroom = Schedule::factory()->bathroom()->create(['day' => 'Senin']);
        $bathroom->students()->attach($student->id);

        $this->actingAs($user)
            ->get(route('treasurer.dashboard'))
            ->assertOk()
            ->assertSeeInOrder([
                'Piket Rayon',
                'Rabu',
                '9 Desember 2026',
                'Piket WC',
                'Senin',
                '7 Desember 2026',
            ]);
    }
}
