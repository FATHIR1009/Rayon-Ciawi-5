<?php

namespace Database\Seeders;

use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database with the real Ciawi 5 data.
     */
    public function run(): void
    {
        User::query()->firstOrCreate(
            ['username' => 'admin'],
            [
                'password' => Hash::make('password123'),
                'role' => User::ROLE_ADMIN,
            ],
        );

        if (Student::query()->count() > 0) {
            return;
        }

        $exitCode = Artisan::call('picket:import', [
            '--fresh' => true,
            '--force' => true,
        ]);

        if ($exitCode !== 0) {
            throw new RuntimeException('Import data piket gagal: '.Artisan::output());
        }

        if ($this->command) {
            $this->command->info(Artisan::output());
        }
    }
}
