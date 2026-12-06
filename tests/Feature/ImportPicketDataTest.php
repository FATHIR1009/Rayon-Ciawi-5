<?php

namespace Tests\Feature;

use App\Models\CashPayment;
use App\Models\InfaqPayment;
use App\Models\Position;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ImportPicketDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_imports_students_positions_and_schedules(): void
    {
        $this->artisan('picket:import', ['--fresh' => true, '--force' => true])
            ->assertSuccessful();

        $this->assertSame(33, Student::count());
        $this->assertSame(33, User::where('role', '!=', User::ROLE_ADMIN)->count());
        $this->assertSame(11, Position::count());

        $this->assertSame(5, Schedule::rayon()->count());
        $this->assertSame(20, Schedule::bathroom()->count());

        $rayon = Schedule::rayon()->where('day', 'Senin')->firstOrFail();
        $this->assertSame(7, $rayon->students()->count());
        $this->assertSame(
            range(1, 7),
            $rayon->students()->get()->pluck('pivot.position')->sort()->values()->all(),
        );

        $this->assertSame(2, Position::where('name', 'Sekretaris')->firstOrFail()->students()->count());
        $this->assertSame(2, Position::where('name', 'Bendahara')->firstOrFail()->students()->count());
        $this->assertSame(7, Position::where('name', 'Duta Adiwiyata')->firstOrFail()->students()->count());

        $this->assertSame(2, User::where('role', User::ROLE_SECRETARY)->count());
        $this->assertSame(2, User::where('role', User::ROLE_TREASURER)->count());
        $this->assertSame(7, User::where('role', User::ROLE_DUTA_KEBERSIHAN)->count());

        $student = Student::query()->with('user')->firstOrFail();
        $this->assertTrue(Hash::check($student->nis, $student->user->password));
    }

    public function test_it_is_idempotent(): void
    {
        $this->artisan('picket:import', ['--fresh' => true, '--force' => true])
            ->assertSuccessful();

        $this->artisan('picket:import', ['--force' => true])
            ->assertSuccessful();

        $this->assertSame(33, Student::count());
        $this->assertSame(5, Schedule::rayon()->count());
        $this->assertSame(20, Schedule::bathroom()->count());
        $this->assertSame(33, User::where('role', '!=', User::ROLE_ADMIN)->count());
    }

    public function test_it_keeps_admin_when_fresh(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->artisan('picket:import', ['--fresh' => true, '--force' => true])
            ->assertSuccessful();

        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'role' => User::ROLE_ADMIN,
        ]);
    }

    public function test_it_removes_dummy_finance_data_when_fresh(): void
    {
        CashPayment::factory()->create();
        InfaqPayment::factory()->create();

        $this->assertSame(1, CashPayment::count());
        $this->assertSame(1, InfaqPayment::count());

        $this->artisan('picket:import', ['--fresh' => true, '--force' => true])
            ->assertSuccessful();

        $this->assertSame(0, CashPayment::count());
        $this->assertSame(0, InfaqPayment::count());
    }

    public function test_it_assigns_the_rotating_task_for_a_report_date(): void
    {
        $this->artisan('picket:import', ['--fresh' => true, '--force' => true])
            ->assertSuccessful();

        $schedule = Schedule::rayon()->where('day', 'Senin')->firstOrFail();
        $student = $schedule->students()->wherePivot('position', 1)->firstOrFail();

        $this->assertSame('Pel', $schedule->taskFor($student, '2026-08-17'));
        $this->assertSame('Nyapu', $schedule->taskFor($student, '2026-08-24'));
    }
}
