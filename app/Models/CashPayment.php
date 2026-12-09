<?php

namespace App\Models;

use App\Support\AcademicYear;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model pembayaran kas mingguan siswa.
 */
class CashPayment extends Model
{
    use HasFactory;

    /**
     * Status pembayaran kas yang sudah lunas.
     */
    public const STATUS_PAID = 'PAID';

    /**
     * Status pembayaran kas yang belum lunas.
     */
    public const STATUS_UNPAID = 'UNPAID';

    protected $fillable = [
        'student_id',
        'recorded_by',
        'amount',
        'week_number',
        'academic_year',
        'payment_date',
        'status',
    ];

    protected $attributes = [
        'status' => self::STATUS_UNPAID,
    ];

    /**
     * Mengisi tahun ajaran otomatis saat pembayaran baru dibuat.
     */
    protected static function booted(): void
    {
        static::creating(function (CashPayment $payment) {
            $payment->academic_year ??= AcademicYear::current();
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
            'payment_date' => 'date',
        ];
    }

    /**
     * Relasi ke siswa pemilik pembayaran kas.
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * Relasi ke user yang mencatat pembayaran.
     */
    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
