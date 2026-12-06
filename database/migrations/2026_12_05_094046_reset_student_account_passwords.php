<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Existing student accounts were created with random passwords. Until the
     * real student data is imported, reset them to the shared default password
     * so they can sign in with their NIS.
     */
    public function up(): void
    {
        $userIds = DB::table('students')
            ->join('users', 'users.id', '=', 'students.user_id')
            ->whereNull('students.deleted_at')
            ->whereIn('users.role', [
                'STUDENT',
                'TREASURER',
                'SECRETARY',
                'DUTA_KEBERSIHAN',
            ])
            ->pluck('students.user_id');

        if ($userIds->isEmpty()) {
            return;
        }

        $password = Hash::make('password123');

        DB::table('users')
            ->whereIn('id', $userIds)
            ->update(['password' => $password]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // The previous random passwords cannot be restored.
    }
};
