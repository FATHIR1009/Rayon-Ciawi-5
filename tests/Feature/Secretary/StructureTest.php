<?php

namespace Tests\Feature\Secretary;

use App\Models\Position;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StructureTest extends TestCase
{
    use RefreshDatabase;

    private function secretary(): User
    {
        return User::factory()->create(['role' => User::ROLE_SECRETARY]);
    }

    public function test_secretary_can_view_structure_page(): void
    {
        $position = Position::create(['name' => 'Ketua Rayon']);
        Student::factory()->create(['position_id' => $position->id, 'name' => 'Ahmad Syarif']);

        $this->actingAs($this->secretary())
            ->get(route('secretary.structure.index'))
            ->assertOk()
            ->assertSee('Struktur Anggota')
            ->assertSee('Ahmad Syarif');
    }

    public function test_secretary_can_create_position(): void
    {
        $this->actingAs($this->secretary())
            ->post(route('secretary.structure.store'), ['name' => 'Kedutaan Gizi'])
            ->assertRedirect(route('secretary.structure.index'));

        $this->assertDatabaseHas('positions', ['name' => 'Kedutaan Gizi']);
    }

    public function test_secretary_cannot_create_bendahara_position(): void
    {
        $response = $this->actingAs($this->secretary())
            ->from(route('secretary.structure.index'))
            ->post(route('secretary.structure.store'), ['name' => 'Bendahara']);

        $response->assertSessionHasErrors('name');
        $this->assertDatabaseMissing('positions', ['name' => 'Bendahara']);
    }

    public function test_secretary_can_rename_position_and_sync_member_roles(): void
    {
        $position = Position::create(['name' => 'Ketua']);
        $student = Student::factory()->create(['position_id' => $position->id]);

        $this->actingAs($this->secretary())
            ->put(route('secretary.structure.update', $position), ['name' => 'Kedutaan Kebersihan'])
            ->assertRedirect(route('secretary.structure.index'));

        $this->assertSame(User::ROLE_DUTA_KEBERSIHAN, $student->user->fresh()->role);
    }

    public function test_secretary_cannot_edit_bendahara_position(): void
    {
        $bendahara = Position::create(['name' => 'Bendahara']);

        $this->actingAs($this->secretary())
            ->put(route('secretary.structure.update', $bendahara), ['name' => 'Bendahara Umum'])
            ->assertRedirect(route('secretary.structure.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('positions', ['id' => $bendahara->id, 'name' => 'Bendahara']);
    }

    public function test_secretary_can_assign_member_and_role_follows_position(): void
    {
        $position = Position::create(['name' => 'Kedutaan Kebersihan']);
        $student = Student::factory()->create();

        $this->actingAs($this->secretary())
            ->put(route('secretary.structure.members.update', $student), ['position_id' => $position->id])
            ->assertRedirect(route('secretary.structure.index'));

        $this->assertSame($position->id, $student->fresh()->position_id);
        $this->assertSame(User::ROLE_DUTA_KEBERSIHAN, $student->user->fresh()->role);

        $this->actingAs($this->secretary())
            ->put(route('secretary.structure.members.update', $student), ['position_id' => null]);

        $this->assertSame(User::ROLE_STUDENT, $student->user->fresh()->role);
    }

    public function test_secretary_can_assign_duta_kebersihan_member(): void
    {
        $position = Position::create(['name' => 'Kedutaan Kebersihan']);
        $student = Student::factory()->create();

        $this->actingAs($this->secretary())
            ->put(route('secretary.structure.members.update', $student), ['position_id' => $position->id]);

        $this->assertSame(User::ROLE_DUTA_KEBERSIHAN, $student->user->fresh()->role);
    }

    public function test_secretary_cannot_assign_or_remove_bendahara(): void
    {
        $bendahara = Position::create(['name' => 'Bendahara']);
        $student = Student::factory()->create();
        $currentBendahara = Student::factory()->create(['position_id' => $bendahara->id]);

        $this->actingAs($this->secretary())
            ->put(route('secretary.structure.members.update', $student), ['position_id' => $bendahara->id])
            ->assertSessionHas('error');

        $this->assertNull($student->fresh()->position_id);

        $this->actingAs($this->secretary())
            ->put(route('secretary.structure.members.update', $currentBendahara), ['position_id' => null])
            ->assertSessionHas('error');

        $this->assertSame($bendahara->id, $currentBendahara->fresh()->position_id);
    }

    public function test_secretary_cannot_create_sekretaris_position(): void
    {
        $response = $this->actingAs($this->secretary())
            ->from(route('secretary.structure.index'))
            ->post(route('secretary.structure.store'), ['name' => 'Sekretaris']);

        $response->assertSessionHasErrors('name');
        $this->assertDatabaseMissing('positions', ['name' => 'Sekretaris']);
    }

    public function test_secretary_cannot_rename_position_to_sekretaris(): void
    {
        $position = Position::create(['name' => 'Ketua']);

        $response = $this->actingAs($this->secretary())
            ->from(route('secretary.structure.index'))
            ->put(route('secretary.structure.update', $position), ['name' => 'Sekretaris']);

        $response->assertSessionHasErrors('name');
        $this->assertDatabaseHas('positions', ['id' => $position->id, 'name' => 'Ketua']);
    }

    public function test_secretary_cannot_edit_or_delete_sekretaris_position(): void
    {
        $sekretaris = Position::create(['name' => 'Sekretaris']);

        $this->actingAs($this->secretary())
            ->put(route('secretary.structure.update', $sekretaris), ['name' => 'Sekretaris Umum'])
            ->assertRedirect(route('secretary.structure.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('positions', ['id' => $sekretaris->id, 'name' => 'Sekretaris']);

        $this->actingAs($this->secretary())
            ->delete(route('secretary.structure.destroy', $sekretaris))
            ->assertRedirect(route('secretary.structure.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('positions', ['id' => $sekretaris->id]);
    }

    public function test_secretary_cannot_assign_or_remove_sekretaris(): void
    {
        $sekretaris = Position::create(['name' => 'Sekretaris']);
        $student = Student::factory()->create();
        $currentSekretaris = Student::factory()->create(['position_id' => $sekretaris->id]);

        $this->actingAs($this->secretary())
            ->put(route('secretary.structure.members.update', $student), ['position_id' => $sekretaris->id])
            ->assertSessionHas('error');

        $this->assertNull($student->fresh()->position_id);

        $this->actingAs($this->secretary())
            ->put(route('secretary.structure.members.update', $currentSekretaris), ['position_id' => null])
            ->assertSessionHas('error');

        $this->assertSame($sekretaris->id, $currentSekretaris->fresh()->position_id);
    }

    public function test_secretary_can_delete_unused_position_but_not_used_position(): void
    {
        $unused = Position::create(['name' => 'Kedutaan Ibadah']);
        $used = Position::create(['name' => 'Ketua Rayon']);
        Student::factory()->create(['position_id' => $used->id]);

        $this->actingAs($this->secretary())
            ->delete(route('secretary.structure.destroy', $unused))
            ->assertRedirect(route('secretary.structure.index'));

        $this->assertDatabaseMissing('positions', ['id' => $unused->id]);

        $this->actingAs($this->secretary())
            ->delete(route('secretary.structure.destroy', $used))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('positions', ['id' => $used->id]);
    }

    public function test_admin_cannot_manage_secretary_structure(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)
            ->get(route('secretary.structure.index'))
            ->assertForbidden();
    }
}
