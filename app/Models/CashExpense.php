<?php

namespace App\Models;

use App\Support\AcademicYear;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Model pengeluaran kas yang dicatat oleh bendahara.
 */
class CashExpense extends Model
{
    use HasFactory;

    protected $fillable = [
        'recorded_by',
        'title',
        'amount',
        'expense_date',
        'academic_year',
    ];

    /**
     * Mengisi tahun ajaran otomatis mengikuti tanggal pengeluaran.
     */
    protected static function booted(): void
    {
        static::creating(function (CashExpense $expense) {
            $expense->academic_year ??= AcademicYear::forDate(
                $expense->expense_date ? Carbon::parse($expense->expense_date) : now()
            );
        });
    }

    /**
     * Menentukan cast atribut model.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'expense_date' => 'date',
        ];
    }

    /**
     * Relasi ke user yang mencatat pengeluaran.
     */
    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
