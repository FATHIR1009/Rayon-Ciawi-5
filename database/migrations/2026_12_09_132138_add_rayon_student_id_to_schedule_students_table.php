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
        Schema::table('schedule_students', function (Blueprint $table) {
            // Diisi hanya untuk jadwal rayon; nilai NULL membebaskan baris piket WC.
            $table->unsignedBigInteger('rayon_student_id')->nullable()->after('student_id');
        });

        // Tandai baris piket rayon yang sudah ada agar aturan sekali seminggu ikut terkunci.
        DB::table('schedule_students')
            ->whereIn('schedule_id', DB::table('schedules')->where('type', 'RAYON')->select('id'))
            ->update(['rayon_student_id' => DB::raw('student_id')]);

        Schema::table('schedule_students', function (Blueprint $table) {
            // Banyak NULL diizinkan, sehingga piket WC tidak terkena batasan ini.
            $table->unique('rayon_student_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('schedule_students', function (Blueprint $table) {
            $table->dropUnique(['rayon_student_id']);
            $table->dropColumn('rayon_student_id');
        });
    }
};
