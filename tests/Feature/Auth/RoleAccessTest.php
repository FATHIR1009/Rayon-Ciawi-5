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

    private function makeStudentUser(string $username = 'ahmad', string $role = User::ROLE_STUDENT): User
    {
        $user = $this->makeUser($role, $username);

        Student::create([
            'user_id' => $user->id,
            'nis' => fake()->unique()->numerify('12209###'),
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
        $this->get('/secretary/dashboard')->assertRedirect(route('login'));
        $this->get('/duta-kebersihan/dashboard')->assertRedirect(route('login'));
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

    public function test_secretary_can_access_secretary_dashboard(): void
    {
        $secretary = $this->makeStudentUser('budi', User::ROLE_SECRETARY);

        $this->actingAs($secretary)
            ->get('/secretary/dashboard')
            ->assertOk();
    }

    public function test_duta_kebersihan_can_access_their_dashboard(): void
    {
        $duta = $this->makeStudentUser('andi', User::ROLE_DUTA_KEBERSIHAN);

        $this->actingAs($duta)
            ->get('/duta-kebersihan/dashboard')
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

    public function test_secretary_and_duta_are_denied_each_others_area(): void
    {
        $secretary = $this->makeStudentUser('budi', User::ROLE_SECRETARY);
        $duta = $this->makeStudentUser('andi', User::ROLE_DUTA_KEBERSIHAN);

        $this->actingAs($secretary)
            ->get('/duta-kebersihan/dashboard')
            ->assertForbidden();

        $this->actingAs($duta)
            ->get('/secretary/dashboard')
            ->assertForbidden();
    }

    public function test_new_student_roles_can_access_shared_student_pages(): void
    {
        $secretary = $this->makeStudentUser('budi', User::ROLE_SECRETARY);
        $duta = $this->makeStudentUser('andi', User::ROLE_DUTA_KEBERSIHAN);
        $treasurer = $this->makeStudentUser('rina', User::ROLE_TREASURER);

        $this->actingAs($secretary)
            ->get('/student/profile')
            ->assertOk();

        $this->actingAs($secretary)
            ->get('/student/finance')
            ->assertOk();

        $this->actingAs($duta)
            ->get('/student/schedule')
            ->assertOk();

        $this->actingAs($duta)
            ->get('/student/finance')
            ->assertOk();

        $this->actingAs($treasurer)
            ->get('/student/profile')
            ->assertOk();

        $this->actingAs($treasurer)
            ->get('/student/finance')
            ->assertOk();
    }
}
