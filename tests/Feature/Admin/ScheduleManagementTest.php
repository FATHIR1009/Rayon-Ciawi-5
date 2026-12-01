<?php

namespace Tests\Feature\Admin;

use App\Models\Schedule;
use App\Models\Student;
use App\Models\User;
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
        $schedule = Schedule::factory()->create(['day' => 'Senin', 'task_type' => 'Piket Rayon']);

        $this->actingAs($this->admin())
            ->get(route('admin.schedules.index', ['edit' => $schedule->id]))
            ->assertOk()
            ->assertSee('Piket Rayon');
    }

    public function test_admin_can_create_schedule_with_students(): void
    {
        $students = Student::factory()->count(2)->create();

        $response = $this->actingAs($this->admin())->post(route('admin.schedules.store'), [
            'day' => 'Selasa',
            'task_type' => 'Kamar Mandi',
            'location_detail' => 'Gedung A Lantai 2',
            'student_ids' => $students->pluck('id')->all(),
        ]);

        $response->assertRedirect(route('admin.schedules.index'));

        $schedule = Schedule::where('task_type', 'Kamar Mandi')->first();

        $this->assertNotNull($schedule);
        $this->assertSame(2, $schedule->students()->count());
    }

    public function test_admin_can_update_schedule_and_sync_students(): void
    {
        $schedule = Schedule::factory()->create(['day' => 'Senin']);
        $first = Student::factory()->create();
        $second = Student::factory()->create();
        $schedule->students()->sync([$first->id]);

        $response = $this->actingAs($this->admin())
            ->put(route('admin.schedules.update', $schedule), [
                'day' => 'Rabu',
                'task_type' => 'Piket Kelas',
                'student_ids' => [$second->id],
            ]);

        $response->assertRedirect(route('admin.schedules.index'));

        $schedule->refresh();
        $this->assertSame('Rabu', $schedule->day);
        $this->assertSame([$second->id], $schedule->students()->pluck('students.id')->all());
    }

    public function test_admin_can_delete_schedule(): void
    {
        $schedule = Schedule::factory()->create();

        $this->actingAs($this->admin())
            ->delete(route('admin.schedules.destroy', $schedule))
            ->assertRedirect(route('admin.schedules.index'));

        $this->assertDatabaseMissing('schedules', ['id' => $schedule->id]);
    }

    public function test_invalid_day_is_rejected(): void
    {
        $response = $this->actingAs($this->admin())->post(route('admin.schedules.store'), [
            'day' => 'Libur',
            'task_type' => 'Piket Rayon',
        ]);

        $response->assertSessionHasErrors('day');
    }
}
