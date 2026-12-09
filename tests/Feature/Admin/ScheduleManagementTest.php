<?php

namespace Tests\Feature\Admin;

use App\Models\Schedule;
use App\Models\Student;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScheduleManagementTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_ADMIN]);
    }

    public function test_admin_can_view_schedules(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-05 09:00', 'Asia/Jakarta'));

        $schedule = Schedule::factory()->rayon()->create(['day' => 'Senin', 'task_type' => 'Piket Rayon']);
        Student::factory()->create(['name' => 'Ahmad Syarif']);
        $schedule->students()->attach(Student::first()->id, ['position' => 1]);

        $this->actingAs($this->admin())
            ->get(route('admin.schedules.index'))
            ->assertOk()
            ->assertSee('Piket Rayon')
            ->assertSee('Ahmad Syarif')
            ->assertSee('7 Desember 2026')
            ->assertSee('Pel');
    }

    public function test_admin_schedule_page_hides_days_that_have_already_passed_this_week(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-09 09:00', 'Asia/Jakarta'));

        Schedule::factory()->bathroom()->create([
            'day' => 'Senin',
            'task_type' => 'Piket WC',
            'location_detail' => 'WC SENIN SUDAH LEWAT',
        ]);

        Schedule::factory()->bathroom()->create([
            'day' => 'Rabu',
            'task_type' => 'Piket WC',
            'location_detail' => 'WC RABU HARI INI',
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.schedules.index'))
            ->assertOk()
            ->assertDontSee('WC SENIN SUDAH LEWAT')
            ->assertSee('WC RABU HARI INI')
            ->assertSee('Minggu ke-1')
            ->assertDontSee('Minggu ke-2');
    }

    public function test_admin_cannot_mutate_schedules(): void
    {
        $schedule = Schedule::factory()->rayon()->create(['day' => 'Senin']);
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/schedules', [
            'day' => 'Selasa',
            'task_type' => 'Piket Rayon',
        ])->assertStatus(405);

        $this->actingAs($admin)->put('/admin/schedules/'.$schedule->id, [
            'day' => 'Rabu',
            'task_type' => 'Piket Rayon',
        ])->assertNotFound();

        $this->actingAs($admin)->delete('/admin/schedules/'.$schedule->id)->assertNotFound();

        $this->assertDatabaseHas('schedules', ['id' => $schedule->id, 'day' => 'Senin']);
    }
}
