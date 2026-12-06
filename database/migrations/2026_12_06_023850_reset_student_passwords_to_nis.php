<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

return new class extends Migration
{
    /**
     * Reset student accounts that still use the old shared password to their NIS.
     * Passwords that were already changed by the students are left untouched.
     */
    public function up(): void
    {
        $students = DB::table('students')
            ->join('users', 'users.id', '=', 'students.user_id')
            ->whereNull('students.deleted_at')
            ->whereIn('users.role', User::STUDENT_ROLES)
            ->orderBy('students.id')
            ->select([
                'students.nis',
                'users.id as user_id',
                'users.password',
            ])
            ->get();

        foreach ($students as $student) {
            if (! is_string($student->password) || ! Hash::check('password123', $student->password)) {
                continue;
            }

            DB::table('users')
                ->where('id', $student->user_id)
                ->update(['password' => Hash::make($student->nis)]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Reset passwords cannot be restored safely.
    }
};
