<?php

namespace Tests\Feature\Admin;

use App\Models\Position;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PositionManagementTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_ADMIN]);
    }

    public function test_admin_can_view_positions_and_members(): void
    {
        $position = Position::create(['name' => 'Ketua Rayon']);
        Student::factory()->create(['position_id' => $position->id, 'name' => 'Ahmad Syarif']);

        $this->actingAs($this->admin())
            ->get(route('admin.positions.index'))
            ->assertOk()
            ->assertSee('Ketua Rayon')
            ->assertSee('Ahmad Syarif');
    }

    public function test_admin_can_create_position(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.positions.store'), ['name' => 'Kedutaan Gizi'])
            ->assertRedirect(route('admin.positions.index'));

        $this->assertDatabaseHas('positions', ['name' => 'Kedutaan Gizi']);
    }

    public function test_admin_cannot_create_admin_controlled_position(): void
    {
        $response = $this->actingAs($this->admin())
            ->from(route('admin.positions.index'))
            ->post(route('admin.positions.store'), ['name' => 'Bendahara']);

        $response->assertSessionHasErrors('name');
        $this->assertDatabaseMissing('positions', ['name' => 'Bendahara']);
    }

    public function test_admin_can_rename_position_and_sync_member_roles(): void
    {
        $position = Position::create(['name' => 'Ketua']);
        $student = Student::factory()->create(['position_id' => $position->id]);

        $this->actingAs($this->admin())
            ->put(route('admin.positions.update', $position), ['name' => 'Kedutaan Kebersihan'])
            ->assertRedirect(route('admin.positions.index'));

        $this->assertSame('Kedutaan Kebersihan', $position->fresh()->name);
        $this->assertSame(User::ROLE_DUTA_KEBERSIHAN, $student->user->fresh()->role);
    }

    public function test_admin_cannot_edit_or_delete_admin_controlled_position(): void
    {
        $bendahara = Position::create(['name' => 'Bendahara']);

        $this->actingAs($this->admin())
            ->put(route('admin.positions.update', $bendahara), ['name' => 'Bendahara Umum'])
            ->assertRedirect(route('admin.positions.index'))
            ->assertSessionHas('error');

        $this->actingAs($this->admin())
            ->delete(route('admin.positions.destroy', $bendahara))
            ->assertRedirect(route('admin.positions.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('positions', ['id' => $bendahara->id, 'name' => 'Bendahara']);
    }

    public function test_admin_can_delete_unused_position_but_not_used_position(): void
    {
        $unused = Position::create(['name' => 'Kedutaan Ibadah']);
        $used = Position::create(['name' => 'Ketua Rayon']);
        Student::factory()->create(['position_id' => $used->id]);

        $this->actingAs($this->admin())
            ->delete(route('admin.positions.destroy', $unused))
            ->assertRedirect(route('admin.positions.index'));

        $this->assertDatabaseMissing('positions', ['id' => $unused->id]);

        $this->actingAs($this->admin())
            ->delete(route('admin.positions.destroy', $used))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('positions', ['id' => $used->id]);
    }

    public function test_admin_can_assign_member_and_role_follows_position(): void
    {
        $position = Position::create(['name' => 'Kedutaan Kebersihan']);
        $student = Student::factory()->create();

        $this->actingAs($this->admin())
            ->put(route('admin.positions.members.update', $student), ['position_id' => $position->id])
            ->assertRedirect(route('admin.positions.index'));

        $this->assertSame($position->id, $student->fresh()->position_id);
        $this->assertSame(User::ROLE_DUTA_KEBERSIHAN, $student->user->fresh()->role);

        $this->actingAs($this->admin())
            ->put(route('admin.positions.members.update', $student), ['position_id' => null]);

        $this->assertNull($student->fresh()->position_id);
        $this->assertSame(User::ROLE_STUDENT, $student->user->fresh()->role);
    }

    public function test_admin_cannot_assign_member_to_admin_controlled_position(): void
    {
        $bendahara = Position::create(['name' => 'Bendahara']);
        $student = Student::factory()->create();

        $this->actingAs($this->admin())
            ->put(route('admin.positions.members.update', $student), ['position_id' => $bendahara->id])
            ->assertSessionHas('error');

        $this->assertNull($student->fresh()->position_id);
    }

    public function test_admin_can_assign_up_to_two_bendahara(): void
    {
        $bendahara = Position::create(['name' => 'Bendahara']);
        $students = Student::factory()->count(2)->create();

        $response = $this->actingAs($this->admin())->put(route('admin.positions.bendahara'), [
            'bendahara_ids' => $students->pluck('id')->all(),
        ]);

        $response->assertRedirect(route('admin.positions.index'));
        $response->assertSessionHasNoErrors();

        foreach ($students as $student) {
            $this->assertSame($bendahara->id, $student->fresh()->position_id);
            $this->assertSame(User::ROLE_TREASURER, $student->user->fresh()->role);
        }
    }

    public function test_more_than_two_bendahara_are_rejected(): void
    {
        Position::create(['name' => 'Bendahara']);
        $students = Student::factory()->count(3)->create();

        $response = $this->actingAs($this->admin())
            ->from(route('admin.positions.index'))
            ->put(route('admin.positions.bendahara'), [
                'bendahara_ids' => $students->pluck('id')->all(),
            ]);

        $response->assertRedirect(route('admin.positions.index'));
        $response->assertSessionHasErrors('bendahara_ids');
        $this->assertSame(0, Student::whereNotNull('position_id')->count());
    }

    public function test_removing_bendahara_restores_student_role(): void
    {
        $bendahara = Position::create(['name' => 'Bendahara']);
        $student = Student::factory()->create(['position_id' => $bendahara->id]);
        $student->user->update(['role' => User::ROLE_TREASURER]);

        $this->actingAs($this->admin())
            ->put(route('admin.positions.bendahara'), ['bendahara_ids' => []])
            ->assertRedirect(route('admin.positions.index'));

        $this->assertNull($student->fresh()->position_id);
        $this->assertSame(User::ROLE_STUDENT, $student->user->fresh()->role);
    }

    public function test_admin_can_assign_up_to_two_sekretaris(): void
    {
        $sekretaris = Position::create(['name' => 'Sekretaris']);
        $students = Student::factory()->count(2)->create();

        $response = $this->actingAs($this->admin())->put(route('admin.positions.sekretaris'), [
            'sekretaris_ids' => $students->pluck('id')->all(),
        ]);

        $response->assertRedirect(route('admin.positions.index'));
        $response->assertSessionHasNoErrors();

        foreach ($students as $student) {
            $this->assertSame($sekretaris->id, $student->fresh()->position_id);
            $this->assertSame(User::ROLE_SECRETARY, $student->user->fresh()->role);
        }
    }

    public function test_more_than_two_sekretaris_are_rejected(): void
    {
        Position::create(['name' => 'Sekretaris']);
        $students = Student::factory()->count(3)->create();

        $response = $this->actingAs($this->admin())
            ->from(route('admin.positions.index'))
            ->put(route('admin.positions.sekretaris'), [
                'sekretaris_ids' => $students->pluck('id')->all(),
            ]);

        $response->assertRedirect(route('admin.positions.index'));
        $response->assertSessionHasErrors('sekretaris_ids');
        $this->assertSame(0, Student::whereNotNull('position_id')->count());
    }

    public function test_removing_sekretaris_restores_student_role(): void
    {
        $sekretaris = Position::create(['name' => 'Sekretaris']);
        $student = Student::factory()->create(['position_id' => $sekretaris->id]);
        $student->user->update(['role' => User::ROLE_SECRETARY]);

        $this->actingAs($this->admin())
            ->put(route('admin.positions.sekretaris'), ['sekretaris_ids' => []])
            ->assertRedirect(route('admin.positions.index'));

        $this->assertNull($student->fresh()->position_id);
        $this->assertSame(User::ROLE_STUDENT, $student->user->fresh()->role);
    }

    public function test_admin_position_page_shows_sekretaris_panel(): void
    {
        Position::create(['name' => 'Sekretaris']);

        $this->actingAs($this->admin())
            ->get(route('admin.positions.index'))
            ->assertOk()
            ->assertSee('Atur Sekretaris');
    }

    public function test_admin_position_page_has_student_search(): void
    {
        Position::create(['name' => 'Bendahara']);
        Student::factory()->create([
            'name' => 'Ahmad Syarif',
            'nis' => '12209001',
            'class' => 'X PPLG 1',
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.positions.index'))
            ->assertOk()
            ->assertSee('Cari nama, NIS, atau kelas...')
            ->assertSee('data-student-search', false)
            ->assertSee('Tambah Jabatan')
            ->assertSee('Daftar Jabatan')
            ->assertSee('Anggota & Jabatan', false)
            ->assertSee('Ahmad Syarif')
            ->assertSee('12209001')
            ->assertSee('X PPLG 1')
            ->assertSee('Tidak ada siswa yang cocok.');
    }

    public function test_secretary_cannot_access_admin_position_pages(): void
    {
        $secretary = User::factory()->create(['role' => User::ROLE_SECRETARY]);

        $this->actingAs($secretary)
            ->get(route('admin.positions.index'))
            ->assertForbidden();
    }
}
