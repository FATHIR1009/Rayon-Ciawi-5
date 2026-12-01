<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InfaqPayment extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'recorded_by',
        'amount_berbagi',
        'amount_masjid',
        'payment_date',
    ];

    protected function casts(): array
    {
        return [
            'amount_berbagi' => 'decimal:2',
            'amount_masjid' => 'decimal:2',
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
