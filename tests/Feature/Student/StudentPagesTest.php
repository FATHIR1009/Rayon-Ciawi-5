<?php

namespace Tests\Feature\Student;

use App\Models\Schedule;
use App\Models\Student;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StudentPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_dashboard_greets_the_user_with_todays_date(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-07 09:00', 'Asia/Jakarta'));

        $student = Student::factory()->create(['name' => 'Ahmad Fathir Almubarok']);

        $this->actingAs($student->user)
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('Halo, Ahmad Fathir Almubarok')
            ->assertSee('Senin, 07 Desember 2026');
    }

    public function test_student_can_view_own_schedule(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-05 09:00', 'Asia/Jakarta'));

        $student = Student::factory()->create();
        $schedule = Schedule::factory()->rayon()->create(['day' => 'Senin', 'task_type' => 'Piket Rayon']);
        $schedule->students()->attach($student->id, ['position' => 1]);

        $this->actingAs($student->user)
            ->get(route('student.schedule.index'))
            ->assertOk()
            ->assertSee('Piket Rayon')
            ->assertSee('Senin')
            ->assertSee('7 Desember 2026')
            ->assertSee('1 jadwal')
            ->assertSee('Pel');
    }

    public function test_treasurer_can_view_personal_schedule_page(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-05 09:00', 'Asia/Jakarta'));

        $user = User::factory()->create(['role' => User::ROLE_TREASURER]);
        $student = Student::factory()->create(['user_id' => $user->id]);
        $schedule = Schedule::factory()->rayon()->create(['day' => 'Rabu']);
        $schedule->students()->attach($student->id, ['position' => 2]);

        $this->actingAs($user)
            ->get(route('student.schedule.index'))
            ->assertOk()
            ->assertSee('9 Desember 2026')
            ->assertSee('Nyapu');
    }

    public function test_student_schedule_page_separates_rayon_and_bathroom_duties(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-05 09:00', 'Asia/Jakarta'));

        $student = Student::factory()->create();

        $rayon = Schedule::factory()->rayon()->create(['day' => 'Rabu']);
        $rayon->students()->attach($student->id, ['position' => 2]);

        $bathroom = Schedule::factory()->bathroom()->create(['day' => 'Senin']);
        $bathroom->students()->attach($student->id);

        $this->actingAs($student->user)
            ->get(route('student.schedule.index'))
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

    public function test_student_schedule_hides_days_that_have_already_passed_this_week(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-09 09:00', 'Asia/Jakarta'));

        $student = Student::factory()->create();

        $passed = Schedule::factory()->bathroom()->create([
            'day' => 'Senin',
            'task_type' => 'Piket WC',
            'location_detail' => 'WC SENIN SUDAH LEWAT',
        ]);
        $passed->students()->attach($student->id);

        $today = Schedule::factory()->bathroom()->create([
            'day' => 'Rabu',
            'task_type' => 'Piket WC',
            'location_detail' => 'WC RABU HARI INI',
        ]);
        $today->students()->attach($student->id);

        $this->actingAs($student->user)
            ->get(route('student.schedule.index'))
            ->assertOk()
            ->assertDontSee('WC SENIN SUDAH LEWAT')
            ->assertSee('WC RABU HARI INI')
            ->assertSee('Minggu ke-1')
            ->assertDontSee('Minggu ke-2');
    }

    public function test_student_can_view_profile(): void
    {
        $student = Student::factory()->create(['bio' => 'Bio lama']);

        $this->actingAs($student->user)
            ->get(route('student.profile.edit'))
            ->assertOk()
            ->assertSee('Bio lama');
    }

    public function test_student_can_update_bio(): void
    {
        $student = Student::factory()->create();

        $response = $this->actingAs($student->user)->put(route('student.profile.update'), [
            'bio' => 'Bio baru saya',
        ]);

        $response->assertRedirect(route('student.profile.edit'));
        $this->assertSame('Bio baru saya', $student->fresh()->bio);
    }

    public function test_student_can_change_password(): void
    {
        $student = Student::factory()->create();

        $response = $this->actingAs($student->user)->put(route('student.profile.update'), [
            'bio' => 'Bio baru',
            'current_password' => 'password123',
            'password' => 'passwordbaru',
            'password_confirmation' => 'passwordbaru',
        ]);

        $response->assertRedirect(route('student.profile.edit'));
        $response->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('passwordbaru', $student->user->fresh()->password));
        $this->assertSame('Bio baru', $student->fresh()->bio);
    }

    public function test_student_cannot_change_password_with_wrong_current_password(): void
    {
        $student = Student::factory()->create();

        $response = $this->actingAs($student->user)->put(route('student.profile.update'), [
            'current_password' => 'password-salah',
            'password' => 'passwordbaru',
            'password_confirmation' => 'passwordbaru',
        ]);

        $response->assertSessionHasErrors('current_password');
        $this->assertTrue(Hash::check('password123', $student->user->fresh()->password));
    }

    public function test_new_password_must_be_at_least_eight_characters(): void
    {
        $student = Student::factory()->create();

        $response = $this->actingAs($student->user)->put(route('student.profile.update'), [
            'current_password' => 'password123',
            'password' => 'pendek',
            'password_confirmation' => 'pendek',
        ]);

        $response->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check('password123', $student->user->fresh()->password));
    }

    public function test_admin_cannot_access_student_profile(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)
            ->get(route('student.profile.edit'))
            ->assertForbidden();
    }
}
