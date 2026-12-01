<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const NEW_INDEX = 'cash_payments_student_id_academic_year_week_number_unique';

    private const OLD_INDEX = 'cash_payments_student_id_week_number_unique';

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('cash_payments', 'academic_year')) {
            Schema::table('cash_payments', function (Blueprint $table) {
                $table->string('academic_year', 9)->default('2026/2027')->after('week_number');
            });
        }

        // Buat index pengganti lebih dulu supaya foreign key student_id tetap punya index.
        if (! $this->hasIndex(self::NEW_INDEX)) {
            Schema::table('cash_payments', function (Blueprint $table) {
                $table->unique(['student_id', 'academic_year', 'week_number']);
            });
        }

        if ($this->hasIndex(self::OLD_INDEX)) {
            Schema::table('cash_payments', function (Blueprint $table) {
                $table->dropUnique(self::OLD_INDEX);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! $this->hasIndex(self::OLD_INDEX)) {
            Schema::table('cash_payments', function (Blueprint $table) {
                $table->unique(['student_id', 'week_number']);
            });
        }

        if ($this->hasIndex(self::NEW_INDEX)) {
            Schema::table('cash_payments', function (Blueprint $table) {
                $table->dropUnique(self::NEW_INDEX);
            });
        }

        if (Schema::hasColumn('cash_payments', 'academic_year')) {
            Schema::table('cash_payments', function (Blueprint $table) {
                $table->dropColumn('academic_year');
            });
        }
    }

    private function hasIndex(string $name): bool
    {
        return collect(Schema::getIndexes('cash_payments'))
            ->contains(fn (array $index) => $index['name'] === $name);
    }
};
