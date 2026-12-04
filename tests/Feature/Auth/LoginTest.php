<?php

namespace Tests\Feature\Auth;

use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role, ?string $username = null): User
    {
        return User::create([
            'username' => $username ?? strtolower($role).'user',
            'password' => 'password123',
            'role' => $role,
        ]);
    }

    private function makeStudent(string $nis = '12209001', string $role = User::ROLE_STUDENT): User
    {
        $user = $this->makeUser($role, 'student-'.$nis);

        Student::create([
            'user_id' => $user->id,
            'nis' => $nis,
            'name' => 'Ahmad Syarif',
            'class' => 'XII PPLG 1',
        ]);

        return $user;
    }

    public function test_login_page_can_be_rendered(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Login Rayon Ciawi 5')
            ->assertSee('NIS');
    }

    public function test_admin_can_login_with_username(): void
    {
        $admin = $this->makeUser(User::ROLE_ADMIN, 'admin');

        $response = $this->post('/login', [
            'mode' => 'staff',
            'login' => 'admin',
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
    }

    public function test_treasurer_can_login_with_username(): void
    {
        $treasurer = $this->makeUser(User::ROLE_TREASURER, 'rina');

        $response = $this->post('/login', [
            'mode' => 'staff',
            'login' => 'rina',
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('treasurer.dashboard'));
        $this->assertAuthenticatedAs($treasurer);
    }

    public function test_student_can_login_with_nis_only(): void
    {
        $user = $this->makeStudent();

        $response = $this->post('/login', [
            'mode' => 'student',
            'nis' => '12209001',
        ]);

        $response->assertRedirect(route('student.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_student_login_fails_with_unknown_nis(): void
    {
        $response = $this->from('/login')->post('/login', [
            'mode' => 'student',
            'nis' => '99999999',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('nis');
        $this->assertGuest();
    }

    public function test_student_cannot_login_through_staff_tab(): void
    {
        $user = User::create([
            'username' => '12209001',
            'password' => 'password123',
            'role' => User::ROLE_STUDENT,
        ]);

        Student::create([
            'user_id' => $user->id,
            'nis' => '12209001',
            'name' => 'Ahmad Syarif',
            'class' => 'XII PPLG 1',
        ]);

        $response = $this->from('/login')->post('/login', [
            'mode' => 'staff',
            'login' => '12209001',
            'password' => 'password123',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_treasurer_cannot_login_through_student_tab(): void
    {
        $this->makeStudent('12209004', User::ROLE_TREASURER);

        $response = $this->from('/login')->post('/login', [
            'mode' => 'student',
            'nis' => '12209004',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('nis');
        $this->assertGuest();
    }

    public function test_secretary_can_login_with_nis_only(): void
    {
        $user = $this->makeStudent('12209003', User::ROLE_SECRETARY);

        $response = $this->post('/login', [
            'mode' => 'student',
            'nis' => '12209003',
        ]);

        $response->assertRedirect(route('secretary.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_duta_kebersihan_can_login_with_nis_only(): void
    {
        $user = $this->makeStudent('12209006', User::ROLE_DUTA_KEBERSIHAN);

        $response = $this->post('/login', [
            'mode' => 'student',
            'nis' => '12209006',
        ]);

        $response->assertRedirect(route('duta.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_secretary_cannot_login_through_staff_tab(): void
    {
        $this->makeStudent('12209003', User::ROLE_SECRETARY);

        $response = $this->from('/login')->post('/login', [
            'mode' => 'staff',
            'login' => '12209003',
            'password' => 'password123',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_duta_kebersihan_cannot_login_through_staff_tab(): void
    {
        $this->makeStudent('12209006', User::ROLE_DUTA_KEBERSIHAN);

        $response = $this->from('/login')->post('/login', [
            'mode' => 'staff',
            'login' => '12209006',
            'password' => 'password123',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_login_fails_with_wrong_password(): void
    {
        $this->makeUser(User::ROLE_ADMIN, 'admin');

        $response = $this->from('/login')->post('/login', [
            'mode' => 'staff',
            'login' => 'admin',
            'password' => 'password-salah',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_authenticated_user_is_redirected_away_from_login_page(): void
    {
        $admin = $this->makeUser(User::ROLE_ADMIN, 'admin');

        $this->actingAs($admin)
            ->get('/login')
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_user_can_logout(): void
    {
        $admin = $this->makeUser(User::ROLE_ADMIN, 'admin');

        $response = $this->actingAs($admin)->post('/logout');

        $response->assertRedirect(route('home'));
        $this->assertGuest();
    }
}
