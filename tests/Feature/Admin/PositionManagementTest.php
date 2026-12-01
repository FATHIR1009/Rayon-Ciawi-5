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

    public function test_admin_can_view_positions(): void
    {
        $position = Position::create(['name' => 'Ketua Rayon']);
        Student::factory()->create(['position_id' => $position->id]);

        $this->actingAs($this->admin())
            ->get(route('admin.positions.index', ['edit' => $position->id]))
            ->assertOk()
            ->assertSee('Ketua Rayon');
    }

    public function test_admin_can_create_position(): void
    {
        $response = $this->actingAs($this->admin())
            ->post(route('admin.positions.store'), ['name' => 'Kedutaan Gizi']);

        $response->assertRedirect(route('admin.positions.index'));
        $this->assertDatabaseHas('positions', ['name' => 'Kedutaan Gizi']);
    }

    public function test_position_name_must_be_unique(): void
    {
        Position::create(['name' => 'Sekretaris']);

        $response = $this->actingAs($this->admin())
            ->post(route('admin.positions.store'), ['name' => 'Sekretaris']);

        $response->assertSessionHasErrors('name');
        $this->assertSame(1, Position::where('name', 'Sekretaris')->count());
    }

    public function test_admin_can_update_position(): void
    {
        $position = Position::create(['name' => 'Lama']);

        $response = $this->actingAs($this->admin())
            ->put(route('admin.positions.update', $position), ['name' => 'Baru']);

        $response->assertRedirect(route('admin.positions.index'));
        $this->assertDatabaseHas('positions', ['id' => $position->id, 'name' => 'Baru']);
    }

    public function test_position_used_by_student_cannot_be_deleted(): void
    {
        $position = Position::create(['name' => 'Bendahara']);
        Student::factory()->create(['position_id' => $position->id]);

        $response = $this->actingAs($this->admin())
            ->delete(route('admin.positions.destroy', $position));

        $response->assertRedirect(route('admin.positions.index'));
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('positions', ['id' => $position->id]);
    }

    public function test_unused_position_can_be_deleted(): void
    {
        $position = Position::create(['name' => 'Kedutaan Ibadah']);

        $this->actingAs($this->admin())
            ->delete(route('admin.positions.destroy', $position))
            ->assertRedirect(route('admin.positions.index'));

        $this->assertDatabaseMissing('positions', ['id' => $position->id]);
    }
}
