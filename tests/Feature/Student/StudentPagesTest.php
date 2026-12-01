<?php

namespace Tests\Feature\Student;

use App\Models\Schedule;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_view_own_schedule(): void
    {
        $student = Student::factory()->create();
        $schedule = Schedule::factory()->create(['day' => 'Senin', 'task_type' => 'Piket Rayon']);
        $schedule->students()->attach($student->id);

        $this->actingAs($student->user)
            ->get(route('student.schedule.index'))
            ->assertOk()
            ->assertSee('Piket Rayon')
            ->assertSee('Senin');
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

    public function test_admin_cannot_access_student_profile(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)
            ->get(route('student.profile.edit'))
            ->assertForbidden();
    }
}
