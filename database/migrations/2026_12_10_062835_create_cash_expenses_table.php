<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('cash_expenses', function (Blueprint $table) {
            $table->id();

            // Bendahara yang mencatat pengeluaran, tetap tersimpan meski akunnya dihapus.
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();

            // Keterangan singkat dan nominal pengeluaran kas.
            $table->string('title');
            $table->decimal('amount', 10, 2);

            // Tanggal pengeluaran dan tahun ajaran untuk kebutuhan rekap bulanan.
            $table->date('expense_date');
            $table->string('academic_year', 9);

            $table->timestamps();

            // Mempercepat rekap bulanan per tahun ajaran.
            $table->index(['academic_year', 'expense_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cash_expenses');
    }
};
