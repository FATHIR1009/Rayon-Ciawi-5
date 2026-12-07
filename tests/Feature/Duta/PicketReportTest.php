<?php

namespace Tests\Feature\Duta;

use App\Models\PicketAttendance;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PicketReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-12-04 15:00:00', 'Asia/Jakarta'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function duta(): User
    {
        return User::factory()->create(['role' => User::ROLE_DUTA_KEBERSIHAN]);
    }

    public function test_duta_can_view_report_page(): void
    {
        $schedule = Schedule::factory()->rayon()->create(['day' => 'Jumat']);
        $student = Student::factory()->create(['name' => 'Ahmad Syarif']);
        $schedule->students()->attach($student->id);

        $this->actingAs($this->duta())
            ->get(route('duta.reports.index', ['date' => '2026-12-04']))
            ->assertOk()
            ->assertSee('Laporan Piket Rayon')
            ->assertSee('Ahmad Syarif');
    }

    public function test_duta_can_store_attendance_for_rayon_only(): void
    {
        $rayon = Schedule::factory()->rayon()->create(['day' => 'Jumat']);
        $rayonStudent = Student::factory()->create();
        $rayon->students()->attach($rayonStudent->id);

        $bathroom = Schedule::factory()->bathroom()->create(['day' => 'Jumat']);
        $bathroomStudent = Student::factory()->create();
        $bathroom->students()->attach($bathroomStudent->id);

        $response = $this->actingAs($this->duta())->post(route('duta.reports.store'), [
            'report_date' => '2026-12-04',
            'attendance' => [
                $rayon->id => [$rayonStudent->id => '1'],
            ],
        ]);

        $response->assertRedirect(route('duta.reports.index', ['date' => '2026-12-04']));

        $this->assertDatabaseHas('picket_attendances', [
            'schedule_id' => $rayon->id,
            'student_id' => $rayonStudent->id,
            'report_date' => '2026-12-04',
            'is_present' => true,
        ]);

        $this->assertDatabaseMissing('picket_attendances', [
            'schedule_id' => $bathroom->id,
            'student_id' => $bathroomStudent->id,
        ]);
    }

    public function test_unchecked_students_are_stored_as_absent(): void
    {
        $schedule = Schedule::factory()->rayon()->create(['day' => 'Jumat']);
        $present = Student::factory()->create();
        $absent = Student::factory()->create();
        $schedule->students()->attach([$present->id, $absent->id]);

        $this->actingAs($this->duta())->post(route('duta.reports.store'), [
            'report_date' => '2026-12-04',
            'attendance' => [
                $schedule->id => [$present->id => '1'],
            ],
        ]);

        $this->assertTrue(PicketAttendance::where('student_id', $present->id)->first()->is_present);
        $this->assertFalse(PicketAttendance::where('student_id', $absent->id)->first()->is_present);
    }

    public function test_report_can_be_filled_for_yesterday(): void
    {
        $schedule = Schedule::factory()->rayon()->create(['day' => 'Kamis']);
        $student = Student::factory()->create();
        $schedule->students()->attach($student->id);

        $response = $this->actingAs($this->duta())->post(route('duta.reports.store'), [
            'report_date' => '2026-12-03',
            'attendance' => [
                $schedule->id => [$student->id => '1'],
            ],
        ]);

        $response->assertRedirect(route('duta.reports.index', ['date' => '2026-12-03']));
        $this->assertDatabaseHas('picket_attendances', [
            'student_id' => $student->id,
            'report_date' => '2026-12-03',
        ]);
    }

    public function test_report_older_than_yesterday_is_rejected(): void
    {
        $schedule = Schedule::factory()->rayon()->create(['day' => 'Rabu']);
        $student = Student::factory()->create();
        $schedule->students()->attach($student->id);

        $response = $this->actingAs($this->duta())
            ->from(route('duta.reports.index'))
            ->post(route('duta.reports.store'), [
                'report_date' => '2026-12-02',
                'attendance' => [
                    $schedule->id => [$student->id => '1'],
                ],
            ]);

        $response->assertSessionHasErrors('report_date');
        $this->assertDatabaseCount('picket_attendances', 0);
    }

    public function test_weekend_report_is_rejected(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-07 15:00:00', 'Asia/Jakarta'));

        $response = $this->actingAs($this->duta())
            ->from(route('duta.reports.index'))
            ->post(route('duta.reports.store'), [
                'report_date' => '2026-12-06',
                'attendance' => [],
            ]);

        $response->assertSessionHasErrors('report_date');
    }

    public function test_duta_can_update_existing_report(): void
    {
        $schedule = Schedule::factory()->rayon()->create(['day' => 'Jumat']);
        $student = Student::factory()->create();
        $schedule->students()->attach($student->id);

        $this->actingAs($this->duta())->post(route('duta.reports.store'), [
            'report_date' => '2026-12-04',
            'attendance' => [$schedule->id => [$student->id => '1']],
        ]);

        $this->actingAs($this->duta())->post(route('duta.reports.store'), [
            'report_date' => '2026-12-04',
            'attendance' => [],
        ]);

        $this->assertFalse(PicketAttendance::where('student_id', $student->id)->first()->is_present);
    }

    public function test_older_report_is_read_only(): void
    {
        $this->actingAs($this->duta())
            ->get(route('duta.reports.index', ['date' => '2026-11-27']))
            ->assertOk()
            ->assertSee('hanya dapat dilihat');
    }

    public function test_saved_report_opens_in_edit_mode(): void
    {
        $schedule = Schedule::factory()->rayon()->create(['day' => 'Jumat']);
        $student = Student::factory()->create();
        $schedule->students()->attach($student->id);

        PicketAttendance::create([
            'schedule_id' => $schedule->id,
            'student_id' => $student->id,
            'report_date' => '2026-12-04',
            'is_present' => true,
            'reported_by' => $this->duta()->id,
        ]);

        $this->actingAs($this->duta())
            ->get(route('duta.reports.index', ['date' => '2026-12-04']))
            ->assertOk()
            ->assertSee('Mode Edit')
            ->assertSee('Batal Edit')
            ->assertSee('Simpan Perubahan')
            ->assertDontSee('Mode Lihat');
    }

    public function test_saved_report_can_be_viewed_without_edit_mode(): void
    {
        $schedule = Schedule::factory()->rayon()->create(['day' => 'Jumat']);
        $student = Student::factory()->create();
        $schedule->students()->attach($student->id);

        PicketAttendance::create([
            'schedule_id' => $schedule->id,
            'student_id' => $student->id,
            'report_date' => '2026-12-04',
            'is_present' => true,
            'reported_by' => $this->duta()->id,
        ]);

        $this->actingAs($this->duta())
            ->get(route('duta.reports.index', ['date' => '2026-12-04', 'mode' => 'view']))
            ->assertOk()
            ->assertSee('Mode Lihat')
            ->assertSee('Edit Laporan')
            ->assertDontSee('Batal Edit')
            ->assertDontSee('Simpan Perubahan');
    }

    public function test_view_mode_without_saved_report_still_shows_the_form(): void
    {
        $schedule = Schedule::factory()->rayon()->create(['day' => 'Jumat']);
        $student = Student::factory()->create(['name' => 'Ahmad Syarif']);
        $schedule->students()->attach($student->id);

        $this->actingAs($this->duta())
            ->get(route('duta.reports.index', ['date' => '2026-12-04', 'mode' => 'view']))
            ->assertOk()
            ->assertSee('Laporan Baru')
            ->assertSee('Simpan Laporan')
            ->assertDontSee('Mode Lihat');
    }

    public function test_report_page_shows_reporter_and_whatsapp_recap(): void
    {
        $duta = $this->duta();
        Student::factory()->create(['user_id' => $duta->id, 'name' => 'Ahmad Fathir Almubarok']);

        $schedule = Schedule::factory()->rayon()->create(['day' => 'Jumat', 'task_type' => 'Piket Rayon']);
        $student = Student::factory()->create(['name' => 'Ahmad Syarif']);
        $schedule->students()->attach($student->id);

        PicketAttendance::create([
            'schedule_id' => $schedule->id,
            'student_id' => $student->id,
            'report_date' => '2026-12-04',
            'is_present' => true,
            'reported_by' => $duta->id,
        ]);

        $this->actingAs($duta)
            ->get(route('duta.reports.index', ['date' => '2026-12-04']))
            ->assertOk()
            ->assertSee('Dilaporkan oleh')
            ->assertSee('Ahmad Fathir Almubarok')
            ->assertSee('Salin untuk WhatsApp')
            ->assertSee('LAPORAN PIKET RAYON CIAWI 5')
            ->assertSee('Hadir: Ahmad Syarif')
            ->assertSee('Hadir: 1/1 siswa');
    }

    public function test_report_history_shows_reporter_and_whatsapp_recap(): void
    {
        $duta = $this->duta();
        Student::factory()->create(['user_id' => $duta->id, 'name' => 'Ahmad Fathir Almubarok']);

        $schedule = Schedule::factory()->rayon()->create(['day' => 'Jumat']);
        $student = Student::factory()->create(['name' => 'Ahmad Syarif']);
        $schedule->students()->attach($student->id);

        PicketAttendance::create([
            'schedule_id' => $schedule->id,
            'student_id' => $student->id,
            'report_date' => '2026-12-04',
            'is_present' => true,
            'reported_by' => $duta->id,
        ]);

        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]))
            ->get(route('admin.picket-reports.index', ['date' => '2026-12-04']))
            ->assertOk()
            ->assertSee('Dilaporkan oleh')
            ->assertSee('Ahmad Fathir Almubarok')
            ->assertSee('Salin untuk WhatsApp');
    }

    public function test_non_duta_cannot_manage_reports(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $secretary = User::factory()->create(['role' => User::ROLE_SECRETARY]);
        $student = Student::factory()->create();

        $this->actingAs($admin)->get(route('duta.reports.index'))->assertForbidden();
        $this->actingAs($secretary)->post(route('duta.reports.store'))->assertForbidden();
        $this->actingAs($student->user)->get(route('duta.reports.index'))->assertForbidden();
    }

    public function test_admin_and_secretary_can_view_report_history(): void
    {
        $schedule = Schedule::factory()->rayon()->create(['day' => 'Jumat']);
        $student = Student::factory()->create(['name' => 'Ahmad Syarif']);
        $schedule->students()->attach($student->id);

        PicketAttendance::create([
            'schedule_id' => $schedule->id,
            'student_id' => $student->id,
            'report_date' => '2026-12-04',
            'is_present' => true,
            'reported_by' => $this->duta()->id,
        ]);

        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]))
            ->get(route('admin.picket-reports.index', ['date' => '2026-12-04']))
            ->assertOk()
            ->assertSee('Ahmad Syarif')
            ->assertSee('Hadir');

        $this->actingAs(User::factory()->create(['role' => User::ROLE_SECRETARY]))
            ->get(route('secretary.picket-reports.index', ['date' => '2026-12-04']))
            ->assertOk()
            ->assertSee('Ahmad Syarif');
    }
}
