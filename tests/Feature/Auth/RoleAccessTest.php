<?php

namespace Tests\Feature\Auth;

use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role, string $username): User
    {
        return User::create([
            'username' => $username,
            'password' => 'password123',
            'role' => $role,
        ]);
    }

    private function makeStudentUser(string $username = 'ahmad'): User
    {
        $user = $this->makeUser(User::ROLE_STUDENT, $username);

        Student::create([
            'user_id' => $user->id,
            'nis' => '12209001',
            'name' => 'Ahmad Syarif',
            'class' => 'XII PPLG 1',
        ]);

        return $user;
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/admin/dashboard')->assertRedirect(route('login'));
        $this->get('/treasurer/dashboard')->assertRedirect(route('login'));
        $this->get('/student/dashboard')->assertRedirect(route('login'));
    }

    public function test_admin_can_access_admin_dashboard(): void
    {
        $admin = $this->makeUser(User::ROLE_ADMIN, 'admin');

        $this->actingAs($admin)
            ->get('/admin/dashboard')
            ->assertOk();
    }

    public function test_treasurer_can_access_treasurer_dashboard(): void
    {
        $treasurer = $this->makeUser(User::ROLE_TREASURER, 'rina');

        $this->actingAs($treasurer)
            ->get('/treasurer/dashboard')
            ->assertOk();
    }

    public function test_student_can_access_student_dashboard(): void
    {
        $student = $this->makeStudentUser();

        $this->actingAs($student)
            ->get('/student/dashboard')
            ->assertOk();
    }

    public function test_student_cannot_access_admin_dashboard(): void
    {
        $student = $this->makeStudentUser();

        $this->actingAs($student)
            ->get('/admin/dashboard')
            ->assertForbidden();
    }

    public function test_treasurer_cannot_access_student_dashboard(): void
    {
        $treasurer = $this->makeUser(User::ROLE_TREASURER, 'rina');

        $this->actingAs($treasurer)
            ->get('/student/dashboard')
            ->assertForbidden();
    }

    public function test_admin_cannot_access_treasurer_dashboard(): void
    {
        $admin = $this->makeUser(User::ROLE_ADMIN, 'admin');

        $this->actingAs($admin)
            ->get('/treasurer/dashboard')
            ->assertForbidden();
    }
}
