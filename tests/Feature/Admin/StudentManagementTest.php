<?php

namespace Tests\Feature\Admin;

use App\Models\Position;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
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
        Student::factory()->create(['class' => 'PPLG XI-4']);
        Student::factory()->create();

        $this->actingAs($this->admin())
            ->get(route('admin.students.index'))
            ->assertOk()
            ->assertSee('Daftar Siswa')
            ->assertSee('id="students-table"', false)
            ->assertSee('data-datatable', false)
            ->assertSee('value="PPLG|XI"', false);
    }

    public function test_admin_can_create_student_with_automatic_account(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.students.create'))
            ->assertOk()
            ->assertSee('Tambah Siswa');

        $response = $this->actingAs($this->admin())->post(route('admin.students.store'), [
            'nis' => '12209001',
            'name' => 'Ahmad Syarif',
            'class' => 'XII PPLG 1',
            'bio' => 'Siswa aktif',
        ]);

        $response->assertRedirect(route('admin.students.index'));

        $this->assertDatabaseHas('students', [
            'nis' => '12209001',
            'name' => 'Ahmad Syarif',
            'position_id' => null,
        ]);

        $user = User::where('username', '12209001')->first();

        $this->assertNotNull($user);
        $this->assertSame(User::ROLE_STUDENT, $user->role);
        $this->assertTrue(Hash::check('12209001', $user->password));
        $this->assertSame($user->id, Student::where('nis', '12209001')->first()->user_id);
    }

    public function test_admin_cannot_change_student_position_from_student_form(): void
    {
        $position = Position::create(['name' => 'Ketua Rayon']);
        $student = Student::factory()->create();

        $this->actingAs($this->admin())->put(route('admin.students.update', $student), [
            'name' => 'Nama Baru',
            'class' => 'XII TJKT 2',
            'position_id' => $position->id,
        ])->assertRedirect(route('admin.students.index'));

        $this->assertNull($student->fresh()->position_id);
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

        $this->actingAs($this->admin())
            ->get(route('admin.students.edit', $student))
            ->assertOk()
            ->assertSee($student->nis);

        $response = $this->actingAs($this->admin())->put(route('admin.students.update', $student), [
            'name' => 'Nama Baru',
            'class' => 'XII TJKT 2',
        ]);

        $response->assertRedirect(route('admin.students.index'));

        $student->refresh();

        $this->assertSame('Nama Baru', $student->name);
        $this->assertSame('XII TJKT 2', $student->class);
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

    public function test_admin_can_fetch_student_datatable(): void
    {
        $student = Student::factory()->create();

        $this->actingAs($this->admin())
            ->getJson(route('admin.students.data', ['draw' => 1, 'start' => 0, 'length' => 10]))
            ->assertOk()
            ->assertJsonStructure(['draw', 'recordsTotal', 'recordsFiltered', 'data'])
            ->assertJsonFragment(['nis' => $student->nis]);
    }

    public function test_student_datatable_filters_by_search_and_class(): void
    {
        $target = Student::factory()->create([
            'name' => 'Ahmad Syarif',
            'class' => 'PPLG XI-4',
        ]);
        Student::factory()->create([
            'name' => 'Ahmad Fauzi',
            'class' => 'PPLG X-1',
        ]);
        Student::factory()->create([
            'name' => 'Budi Santoso',
            'class' => 'TJKT XI-2',
        ]);

        $this->actingAs($this->admin())
            ->getJson(route('admin.students.data', [
                'draw' => 1,
                'start' => 0,
                'length' => 10,
                'q' => 'Ahmad',
                'kelas' => 'PPLG|XI',
            ]))
            ->assertOk()
            ->assertJsonFragment(['nis' => $target->nis])
            ->assertJsonMissing(['name' => 'Ahmad Fauzi'])
            ->assertJsonMissing(['name' => 'Budi Santoso']);
    }

    public function test_student_datatable_class_filter_supports_level_first_format(): void
    {
        $target = Student::factory()->create(['class' => 'XII PPLG 1']);
        $other = Student::factory()->create(['class' => 'XII TJKT 2']);

        $this->actingAs($this->admin())
            ->getJson(route('admin.students.data', [
                'draw' => 1,
                'start' => 0,
                'length' => 10,
                'kelas' => 'PPLG|XII',
            ]))
            ->assertOk()
            ->assertJsonFragment(['nis' => $target->nis])
            ->assertJsonMissing(['nis' => $other->nis]);
    }

    public function test_non_admin_cannot_fetch_student_datatable(): void
    {
        $treasurer = User::factory()->create(['role' => User::ROLE_TREASURER]);

        $this->actingAs($treasurer)
            ->getJson(route('admin.students.data'))
            ->assertForbidden();
    }
}
