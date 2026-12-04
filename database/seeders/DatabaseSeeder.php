<?php

namespace Database\Seeders;

use App\Models\CashPayment;
use App\Models\InfaqPayment;
use App\Models\Position;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Admin / Pembimbing Siswa (tidak wajib punya record students)
        User::create([
            'username' => 'admin',
            'password' => Hash::make('password123'),
            'role' => 'ADMIN',
        ]);

        // 2. Positions
        $positionsData = [
            'Ketua Rayon',
            'Wakil Ketua',
            'Sekretaris',
            'Bendahara',
            'Kedutaan Gizi',
            'Kedutaan Kebersihan',
            'Kedutaan Keamanan',
            'Kedutaan Ibadah',
            'Anggota',
        ];

        $positions = [];
        foreach ($positionsData as $posName) {
            $positions[$posName] = Position::create(['name' => $posName]);
        }

        // 3. Students + linked Users
        $studentsData = [
            ['username' => 'ahmad', 'role' => 'STUDENT', 'nis' => '12209001', 'name' => 'Ahmad Syarif', 'class' => 'XII PPLG 1', 'position' => 'Ketua Rayon'],
            ['username' => 'siti', 'role' => 'STUDENT', 'nis' => '12209002', 'name' => 'Siti Fatimah', 'class' => 'XII PPLG 2', 'position' => 'Wakil Ketua'],
            ['username' => 'budi', 'role' => 'SECRETARY', 'nis' => '12209003', 'name' => 'Budi Setiawan', 'class' => 'XI TJKT 1', 'position' => 'Sekretaris'],
            ['username' => 'rina', 'role' => 'TREASURER', 'nis' => '12209004', 'name' => 'Rina Herlina', 'class' => 'XI PPLG 1', 'position' => 'Bendahara'],
            ['username' => 'fajar', 'role' => 'STUDENT', 'nis' => '12209005', 'name' => 'Fajar Hidayat', 'class' => 'XI DKV 1', 'position' => 'Kedutaan Gizi'],
            ['username' => 'andi', 'role' => 'DUTA_KEBERSIHAN', 'nis' => '12209006', 'name' => 'Andi Wijaya', 'class' => 'X PPLG 1', 'position' => 'Kedutaan Kebersihan'],
            ['username' => 'rizky', 'role' => 'STUDENT', 'nis' => '12209007', 'name' => 'Rizky Pratama', 'class' => 'X TJKT 2', 'position' => 'Kedutaan Keamanan'],
            ['username' => 'luqman', 'role' => 'STUDENT', 'nis' => '12209008', 'name' => 'M. Luqman', 'class' => 'XI PPLG 2', 'position' => 'Kedutaan Ibadah'],
        ];

        $students = [];
        $users = [];
        foreach ($studentsData as $data) {
            $user = User::create([
                'username' => $data['username'],
                'password' => Hash::make('password123'),
                'role' => $data['role'],
            ]);

            $users[] = $user;

            $students[] = Student::create([
                'user_id' => $user->id,
                'position_id' => $positions[$data['position']]->id,
                'nis' => $data['nis'],
                'name' => $data['name'],
                'class' => $data['class'],
                'avatar' => null,
                'bio' => 'Siswa Rayon Ciawi 5',
            ]);
        }

        // 4. Schedules & schedule_students
        $seninRayon = Schedule::create([
            'type' => Schedule::TYPE_RAYON,
            'day' => 'Senin',
            'task_type' => 'Piket Rayon',
            'location_detail' => null,
        ]);
        $seninRayon->students()->attach([$students[0]->id, $students[1]->id]);

        $selasaRayon = Schedule::create([
            'type' => Schedule::TYPE_RAYON,
            'day' => 'Selasa',
            'task_type' => 'Piket Rayon',
            'location_detail' => null,
        ]);
        $selasaRayon->students()->attach([$students[2]->id, $students[3]->id]);

        $rabuRayon = Schedule::create([
            'type' => Schedule::TYPE_RAYON,
            'day' => 'Rabu',
            'task_type' => 'Piket Rayon',
            'location_detail' => null,
        ]);
        $rabuRayon->students()->attach([$students[4]->id, $students[5]->id]);

        $kamisRayon = Schedule::create([
            'type' => Schedule::TYPE_RAYON,
            'day' => 'Kamis',
            'task_type' => 'Piket Rayon',
            'location_detail' => null,
        ]);
        $kamisRayon->students()->attach([$students[6]->id]);

        $jumatRayon = Schedule::create([
            'type' => Schedule::TYPE_RAYON,
            'day' => 'Jumat',
            'task_type' => 'Piket Rayon',
            'location_detail' => null,
        ]);
        $jumatRayon->students()->attach([$students[7]->id]);

        $kamarMandi1 = Schedule::create([
            'type' => Schedule::TYPE_BATHROOM,
            'day' => 'Bulanan',
            'task_type' => 'Kamar Mandi',
            'location_detail' => 'Gedung A, Lantai 2, Pintu 3',
        ]);
        $kamarMandi1->students()->attach([$students[2]->id, $students[3]->id]);

        // 5. Sample Cash & Infaq Payments (recorded_by = Bendahara / Rina)
        $treasurerId = $users[3]->id;

        $cashPayments = [
            // Minggu 1 - 5 Oktober 2026
            ['student' => 0, 'week' => 1, 'date' => '2026-10-05', 'status' => 'PAID'],
            ['student' => 1, 'week' => 1, 'date' => '2026-10-05', 'status' => 'PAID'],
            ['student' => 2, 'week' => 1, 'date' => '2026-10-05', 'status' => 'PAID'],
            ['student' => 3, 'week' => 1, 'date' => '2026-10-05', 'status' => 'PAID'],
            ['student' => 4, 'week' => 1, 'date' => '2026-10-05', 'status' => 'PAID'],
            ['student' => 5, 'week' => 1, 'date' => '2026-10-05', 'status' => 'UNPAID'],

            // Minggu 2 - 12 Oktober 2026
            ['student' => 0, 'week' => 2, 'date' => '2026-10-12', 'status' => 'PAID'],
            ['student' => 1, 'week' => 2, 'date' => '2026-10-12', 'status' => 'PAID'],
            ['student' => 2, 'week' => 2, 'date' => '2026-10-12', 'status' => 'UNPAID'],
            ['student' => 3, 'week' => 2, 'date' => '2026-10-12', 'status' => 'PAID'],
            ['student' => 4, 'week' => 2, 'date' => '2026-10-12', 'status' => 'UNPAID'],

            // Minggu 3 - 19 Oktober 2026
            ['student' => 0, 'week' => 3, 'date' => '2026-10-19', 'status' => 'PAID'],
            ['student' => 1, 'week' => 3, 'date' => '2026-10-19', 'status' => 'UNPAID'],
            ['student' => 2, 'week' => 3, 'date' => '2026-10-19', 'status' => 'UNPAID'],
            ['student' => 3, 'week' => 3, 'date' => '2026-10-19', 'status' => 'PAID'],
            ['student' => 5, 'week' => 3, 'date' => '2026-10-19', 'status' => 'UNPAID'],
        ];

        foreach ($cashPayments as $payment) {
            CashPayment::create([
                'student_id' => $students[$payment['student']]->id,
                'recorded_by' => $treasurerId,
                'amount' => 5000.00,
                'week_number' => $payment['week'],
                'payment_date' => $payment['date'],
                'status' => $payment['status'],
            ]);
        }

        $infaqPayments = [
            ['student' => 0, 'date' => '2026-10-02', 'berbagi' => 2000.00, 'masjid' => 3000.00],
            ['student' => 1, 'date' => '2026-10-02', 'berbagi' => 2000.00, 'masjid' => 2000.00],
            ['student' => 2, 'date' => '2026-10-02', 'berbagi' => 0.00, 'masjid' => 5000.00],
            ['student' => 3, 'date' => '2026-10-09', 'berbagi' => 3000.00, 'masjid' => 3000.00],
            ['student' => 4, 'date' => '2026-10-09', 'berbagi' => 2000.00, 'masjid' => 0.00],
            ['student' => 0, 'date' => '2026-10-16', 'berbagi' => 2500.00, 'masjid' => 2500.00],
        ];

        foreach ($infaqPayments as $payment) {
            InfaqPayment::create([
                'student_id' => $students[$payment['student']]->id,
                'recorded_by' => $treasurerId,
                'amount_berbagi' => $payment['berbagi'],
                'amount_masjid' => $payment['masjid'],
                'payment_date' => $payment['date'],
            ]);
        }
    }
}
