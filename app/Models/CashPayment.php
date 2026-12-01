<?php

namespace App\Models;

use App\Support\AcademicYear;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CashPayment extends Model
{
    use HasFactory;

    public const STATUS_PAID = 'PAID';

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

    protected static function booted(): void
    {
        static::creating(function (CashPayment $payment) {
            $payment->academic_year ??= AcademicYear::current();
        });
    }

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'payment_date' => 'date',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
