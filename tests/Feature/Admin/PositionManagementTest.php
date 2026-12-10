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

    public function test_admin_cannot_create_or_change_positions(): void
    {
        $position = Position::create(['name' => 'Sekretaris']);
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/positions', ['name' => 'Kedutaan Gizi'])->assertStatus(405);
        $this->actingAs($admin)->put('/admin/positions/'.$position->id, ['name' => 'Baru'])->assertNotFound();
        $this->actingAs($admin)->delete('/admin/positions/'.$position->id)->assertNotFound();

        $this->assertDatabaseMissing('positions', ['name' => 'Kedutaan Gizi']);
        $this->assertDatabaseHas('positions', ['id' => $position->id, 'name' => 'Sekretaris']);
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
