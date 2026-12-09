<?php

namespace Tests\Feature\Secretary;

use App\Models\Schedule;
use App\Models\Student;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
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

    public function test_rayon_schedule_rejects_more_than_seven_students(): void
    {
        $students = Student::factory()->count(8)->create();

        $response = $this->actingAs($this->secretary())
            ->from(route('secretary.schedules.index'))
            ->post(route('secretary.schedules.store'), [
                'day' => 'Senin',
                'task_type' => 'Piket Rayon',
                'student_ids' => $students->pluck('id')->all(),
            ]);

        $response->assertSessionHasErrors('student_ids');
        $this->assertSame(0, Schedule::where('type', Schedule::TYPE_RAYON)->count());
    }

    public function test_rayon_schedule_allows_seven_students(): void
    {
        $students = Student::factory()->count(7)->create();

        $this->actingAs($this->secretary())->post(route('secretary.schedules.store'), [
            'day' => 'Senin',
            'task_type' => 'Piket Rayon',
            'student_ids' => $students->pluck('id')->all(),
        ])->assertRedirect(route('secretary.schedules.index'));

        $schedule = Schedule::where('type', Schedule::TYPE_RAYON)->where('day', 'Senin')->first();

        $this->assertNotNull($schedule);
        $this->assertSame(7, $schedule->students()->count());
    }

    public function test_randomize_save_rejects_more_than_seven_students_in_a_day(): void
    {
        $students = Student::factory()->count(8)->create(['class' => 'X PPLG 1']);

        $assignments = ['Senin' => []];

        foreach ($students as $index => $student) {
            $assignments['Senin'][$student->id] = ($index % 7) + 1;
        }

        $this->actingAs($this->secretary())
            ->post(route('secretary.schedules.randomize.save'), ['assignments' => $assignments])
            ->assertSessionHasErrors('assignments');

        $this->assertSame(0, Schedule::where('type', Schedule::TYPE_RAYON)->count());
    }

    public function test_randomize_rejects_when_students_exceed_capacity(): void
    {
        Student::factory()->count(18)->create(['class' => 'X PPLG 1']);
        Student::factory()->count(18)->create(['class' => 'XI PPLG 1']);

        $this->actingAs($this->secretary())
            ->post(route('secretary.schedules.randomize'))
            ->assertRedirect()
            ->assertSessionHas('randomize_error');
    }

    public function test_rayon_once_a_week_is_locked_at_database_level(): void
    {
        $student = Student::factory()->create();
        $first = Schedule::factory()->rayon()->create(['day' => 'Senin']);
        $second = Schedule::factory()->rayon()->create(['day' => 'Selasa']);

        $first->students()->attach($student->id, ['rayon_student_id' => $student->id]);

        $this->expectException(QueryException::class);

        $second->students()->attach($student->id, ['rayon_student_id' => $student->id]);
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

    public function test_secretary_can_randomize_and_save_rayon_week(): void
    {
        Student::factory()->count(3)->create(['class' => 'X PPLG 1']);
        Student::factory()->count(3)->create(['class' => 'XI PPLG 1']);

        $this->actingAs($this->secretary())
            ->post(route('secretary.schedules.randomize'))
            ->assertRedirect(route('secretary.schedules.index'))
            ->assertSessionHas('rayon_preview');

        $preview = session('rayon_preview');

        $assignments = [];
        foreach (Schedule::PICKET_DAYS as $day) {
            foreach ($preview[$day] as $student) {
                $assignments[$day][$student['id']] = $student['position'];
            }
        }

        $this->actingAs($this->secretary())
            ->post(route('secretary.schedules.randomize.save'), ['assignments' => $assignments])
            ->assertRedirect(route('secretary.schedules.index'))
            ->assertSessionHas('status');

        $this->assertSame(5, Schedule::where('type', Schedule::TYPE_RAYON)->count());
        $this->assertSame(6, Schedule::where('type', Schedule::TYPE_RAYON)->withCount('students')->get()->sum('students_count'));
    }

    public function test_randomize_requires_both_class_x_and_xi(): void
    {
        Student::factory()->count(3)->create(['class' => 'X PPLG 1']);

        $this->actingAs($this->secretary())
            ->post(route('secretary.schedules.randomize'))
            ->assertRedirect()
            ->assertSessionHas('randomize_error');
    }

    public function test_schedule_page_shows_rotation_table_and_separate_rayon_wc_sections(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-07 09:00', 'Asia/Jakarta'));

        Schedule::factory()->rayon()->create(['day' => 'Senin']);
        Schedule::factory()->bathroom()->create([
            'day' => 'Senin',
            'location_detail' => 'WC PUTRI PAJAJARAN 1 LANTAI 4 PINTU 6',
        ]);

        $this->actingAs($this->secretary())
            ->get(route('secretary.schedules.index'))
            ->assertOk()
            ->assertSee('Rotasi Tugas Piket 4 Minggu')
            ->assertSee('Piket Rayon')
            ->assertSee('Piket WC')
            ->assertSee('Orang ke-1')
            ->assertSee('Minggu 4')
            ->assertSee('WC PUTRI PAJAJARAN 1 LANTAI 4 PINTU 6')
            ->assertSee('Nama')
            ->assertSee('Tugas')
            ->assertDontSee('Acak Urutan Tugas Rotasi');
    }

    public function test_schedule_page_hides_days_that_have_already_passed_this_week(): void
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

        $this->actingAs($this->secretary())
            ->get(route('secretary.schedules.index'))
            ->assertOk()
            ->assertDontSee('WC SENIN SUDAH LEWAT')
            ->assertSee('WC RABU HARI INI')
            ->assertSee('Minggu ke-1')
            ->assertDontSee('Minggu ke-2');
    }
}
