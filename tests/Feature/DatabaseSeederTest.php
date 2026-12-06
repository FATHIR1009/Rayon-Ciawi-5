<?php

namespace Tests\Feature;

use App\Models\Position;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_seeds_the_real_data_without_dummy_records(): void
    {
        $this->seed();

        $this->assertSame(33, Student::count());
        $this->assertSame(11, Position::count());
        $this->assertSame(5, Schedule::rayon()->count());
        $this->assertSame(20, Schedule::bathroom()->count());

        $this->assertDatabaseHas('users', [
            'username' => 'admin',
            'role' => User::ROLE_ADMIN,
        ]);
        $this->assertDatabaseMissing('users', ['username' => 'ahmad']);
        $this->assertDatabaseMissing('positions', ['name' => 'Kedutaan Gizi']);
    }

    public function test_it_keeps_existing_students_when_seeded_again(): void
    {
        $this->seed();

        $student = Student::query()->firstOrFail();

        $this->seed();

        $this->assertSame(33, Student::count());
        $this->assertDatabaseHas('students', ['id' => $student->id]);
    }
}
