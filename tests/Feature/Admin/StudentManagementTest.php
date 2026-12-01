<?php

namespace Tests\Feature\Admin;

use App\Models\Position;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentManagementTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_ADMIN]);
    }

    public function test_admin_can_view_student_index(): void
    {
        Student::factory()->count(2)->create();

        $this->actingAs($this->admin())
            ->get(route('admin.students.index'))
            ->assertOk()
            ->assertSee('Daftar Siswa');
    }

    public function test_admin_can_create_student_with_automatic_account(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.students.create'))
            ->assertOk()
            ->assertSee('Tambah Siswa');

        $position = Position::create(['name' => 'Ketua Rayon']);

        $response = $this->actingAs($this->admin())->post(route('admin.students.store'), [
            'nis' => '12209001',
            'name' => 'Ahmad Syarif',
            'class' => 'XII PPLG 1',
            'position_id' => $position->id,
            'bio' => 'Siswa aktif',
        ]);

        $response->assertRedirect(route('admin.students.index'));

        $this->assertDatabaseHas('students', [
            'nis' => '12209001',
            'name' => 'Ahmad Syarif',
            'position_id' => $position->id,
        ]);

        $user = User::where('username', '12209001')->first();

        $this->assertNotNull($user);
        $this->assertSame(User::ROLE_STUDENT, $user->role);
        $this->assertSame($user->id, Student::where('nis', '12209001')->first()->user_id);
    }

    public function test_bendahara_position_creates_treasurer_account(): void
    {
        $position = Position::create(['name' => 'Bendahara']);

        $this->actingAs($this->admin())->post(route('admin.students.store'), [
            'nis' => '12209004',
            'name' => 'Rina Herlina',
            'class' => 'XI PPLG 1',
            'position_id' => $position->id,
        ]);

        $this->assertSame(
            User::ROLE_TREASURER,
            User::where('username', '12209004')->first()->role,
        );
    }

    public function test_nis_must_be_unique(): void
    {
        Student::factory()->create(['nis' => '12209001']);

        $response = $this->actingAs($this->admin())
            ->from(route('admin.students.create'))
            ->post(route('admin.students.store'), [
                'nis' => '12209001',
                'name' => 'Siswa Baru',
                'class' => 'X PPLG 1',
            ]);

        $response->assertRedirect(route('admin.students.create'));
        $response->assertSessionHasErrors('nis');
        $this->assertSame(1, Student::where('nis', '12209001')->count());
    }

    public function test_admin_can_update_student(): void
    {
        $student = Student::factory()->create();
        $position = Position::create(['name' => 'Wakil Ketua']);

        $this->actingAs($this->admin())
            ->get(route('admin.students.edit', $student))
            ->assertOk()
            ->assertSee($student->nis);

        $response = $this->actingAs($this->admin())->put(route('admin.students.update', $student), [
            'name' => 'Nama Baru',
            'class' => 'XII TJKT 2',
            'position_id' => $position->id,
        ]);

        $response->assertRedirect(route('admin.students.index'));

        $student->refresh();

        $this->assertSame('Nama Baru', $student->name);
        $this->assertSame('XII TJKT 2', $student->class);
        $this->assertSame($position->id, $student->position_id);
    }

    public function test_admin_can_archive_student_and_revoke_account(): void
    {
        $student = Student::factory()->create();
        $user = $student->user;

        $response = $this->actingAs($this->admin())
            ->delete(route('admin.students.destroy', $student));

        $response->assertRedirect(route('admin.students.index'));
        $this->assertSoftDeleted('students', ['id' => $student->id]);
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_treasurer_cannot_manage_students(): void
    {
        $treasurer = User::factory()->create(['role' => User::ROLE_TREASURER]);

        $this->actingAs($treasurer)
            ->get(route('admin.students.index'))
            ->assertForbidden();
    }
}
