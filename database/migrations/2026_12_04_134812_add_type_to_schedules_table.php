<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('schedules', function (Blueprint $table) {
            $table->string('type', 20)->default('RAYON');
        });

        DB::table('schedules')
            ->whereRaw('LOWER(task_type) LIKE ?', ['%kamar mandi%'])
            ->orWhereRaw('LOWER(task_type) LIKE ?', ['%toilet%'])
            ->orWhereRaw('LOWER(task_type) LIKE ?', ['%wc%'])
            ->update(['type' => 'BATHROOM']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('schedules', function (Blueprint $table) {
            $table->dropColumn('type');
        });
    }
};
