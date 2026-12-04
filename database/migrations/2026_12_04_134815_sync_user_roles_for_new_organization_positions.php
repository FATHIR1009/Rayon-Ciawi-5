<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $roles = [
            'sekretaris' => 'SECRETARY',
            'kebersihan' => 'DUTA_KEBERSIHAN',
            'bendahara' => 'TREASURER',
        ];

        foreach ($roles as $keyword => $role) {
            $userIds = DB::table('students')
                ->join('positions', 'positions.id', '=', 'students.position_id')
                ->whereNull('students.deleted_at')
                ->whereRaw('LOWER(positions.name) LIKE ?', ["%{$keyword}%"])
                ->whereNotNull('students.user_id')
                ->pluck('students.user_id');

            if ($userIds->isNotEmpty()) {
                DB::table('users')->whereIn('id', $userIds)->update(['role' => $role]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $userIds = DB::table('students')
            ->join('positions', 'positions.id', '=', 'students.position_id')
            ->where(function ($query) {
                $query->whereRaw('LOWER(positions.name) LIKE ?', ['%sekretaris%'])
                    ->orWhereRaw('LOWER(positions.name) LIKE ?', ['%kebersihan%']);
            })
            ->whereNotNull('students.user_id')
            ->pluck('students.user_id');

        if ($userIds->isNotEmpty()) {
            DB::table('users')->whereIn('id', $userIds)->update(['role' => 'STUDENT']);
        }
    }
};
