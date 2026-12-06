<?php

namespace Tests\Feature\Secretary;

use App\Models\Schedule;
use App\Models\Student;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScheduleTest extends TestCase
{
    use RefreshDatabase;

    private function secretary(): User
    {
        return User::factory()->create(['role' => User::ROLE_SECRETARY]);
    }

    public function test_secretary_can_view_schedule_page(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-05 09:00', 'Asia/Jakarta'));

        $schedule = Schedule::factory()->rayon()->create(['day' => 'Senin', 'task_type' => 'Piket Rayon']);
        $student = Student::factory()->create(['name' => 'Ahmad Syarif']);
        $schedule->students()->attach($student->id, ['position' => 1]);

        $this->actingAs($this->secretary())
            ->get(route('secretary.schedules.index'))
            ->assertOk()
            ->assertSee('Piket Rayon')
            ->assertSee('Ahmad Syarif')
            ->assertSee('7 Desember 2026')
            ->assertSee('Pel');
    }

    public function test_secretary_can_create_rayon_schedule_with_students(): void
    {
        $students = Student::factory()->count(2)->create();

        $response = $this->actingAs($this->secretary())->post(route('secretary.schedules.store'), [
            'day' => 'Selasa',
            'task_type' => 'Piket Rayon',
            'location_detail' => 'Ruang XII PPLG 1',
            'student_ids' => $students->pluck('id')->all(),
        ]);

        $response->assertRedirect(route('secretary.schedules.index'));

        $schedule = Schedule::where('type', Schedule::TYPE_RAYON)->where('day', 'Selasa')->first();

        $this->assertNotNull($schedule);
        $this->assertSame(2, $schedule->students()->count());
    }

    public function test_weekend_day_is_rejected(): void
    {
        $response = $this->actingAs($this->secretary())->post(route('secretary.schedules.store'), [
            'day' => 'Sabtu',
            'task_type' => 'Piket Rayon',
        ]);

        $response->assertSessionHasErrors('day');
    }

    public function test_student_cannot_have_two_rayon_schedules(): void
    {
        $student = Student::factory()->create();
        $first = Schedule::factory()->rayon()->create(['day' => 'Senin']);
        $first->students()->attach($student->id);

        $response = $this->actingAs($this->secretary())
            ->from(route('secretary.schedules.index'))
            ->post(route('secretary.schedules.store'), [
                'day' => 'Rabu',
                'task_type' => 'Piket Rayon',
                'student_ids' => [$student->id],
            ]);

        $response->assertSessionHasErrors('student_ids');
        $this->assertSame(1, Schedule::where('type', Schedule::TYPE_RAYON)->count());
    }

    public function test_student_may_have_rayon_and_bathroom_schedule(): void
    {
        $student = Student::factory()->create();
        $rayon = Schedule::factory()->rayon()->create(['day' => 'Senin']);
        $rayon->students()->attach($student->id);

        $this->actingAs($this->secretary())->post(route('secretary.schedules.store'), [
            'day' => 'Kamis',
            'task_type' => 'Piket Rayon',
            'student_ids' => [$student->id],
        ])->assertSessionHasErrors('student_ids');

        $bathroom = Schedule::factory()->bathroom()->create(['day' => 'Bulanan']);
        $bathroom->students()->attach($student->id);

        $this->assertSame(2, $student->schedules()->count());
    }

    public function test_secretary_can_update_rayon_schedule_and_sync_students(): void
    {
        $schedule = Schedule::factory()->rayon()->create(['day' => 'Senin']);
        $first = Student::factory()->create();
        $second = Student::factory()->create();
        $schedule->students()->attach($first->id);

        $response = $this->actingAs($this->secretary())
            ->put(route('secretary.schedules.update', $schedule), [
                'day' => 'Rabu',
                'task_type' => 'Piket Rayon',
                'student_ids' => [$second->id],
            ]);

        $response->assertRedirect(route('secretary.schedules.index'));

        $schedule->refresh();
        $this->assertSame('Rabu', $schedule->day);
        $this->assertSame([$second->id], $schedule->students()->pluck('students.id')->all());
    }

    public function test_secretary_can_delete_rayon_schedule(): void
    {
        $schedule = Schedule::factory()->rayon()->create();

        $this->actingAs($this->secretary())
            ->delete(route('secretary.schedules.destroy', $schedule))
            ->assertRedirect(route('secretary.schedules.index'));

        $this->assertDatabaseMissing('schedules', ['id' => $schedule->id]);
    }

    public function test_bathroom_schedule_cannot_be_changed_from_this_page(): void
    {
        $schedule = Schedule::factory()->bathroom()->create();

        $this->actingAs($this->secretary())
            ->put(route('secretary.schedules.update', $schedule), [
                'day' => 'Senin',
                'task_type' => 'Piket WC',
            ])
            ->assertForbidden();

        $this->actingAs($this->secretary())
            ->delete(route('secretary.schedules.destroy', $schedule))
            ->assertForbidden();
    }

    public function test_student_cannot_manage_schedules(): void
    {
        $student = Student::factory()->create();

        $this->actingAs($student->user)
            ->get(route('secretary.schedules.index'))
            ->assertForbidden();
    }
}
