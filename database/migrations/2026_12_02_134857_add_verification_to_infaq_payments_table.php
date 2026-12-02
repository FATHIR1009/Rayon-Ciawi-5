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
        Schema::table('infaq_payments', function (Blueprint $table) {
            $table->string('status', 20)->default('PENDING')->after('payment_date');
            $table->foreignId('verified_by')->nullable()->after('status')->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable()->after('verified_by');
            $table->index('status');
        });

        // Catatan yang sudah ada dianggap sudah diverifikasi bendahara.
        DB::table('infaq_payments')->update(['status' => 'VERIFIED']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('infaq_payments', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropConstrainedForeignId('verified_by');
            $table->dropColumn(['status', 'verified_at']);
        });
    }
};
