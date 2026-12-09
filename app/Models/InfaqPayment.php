<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model pembayaran infaq siswa.
 */
class InfaqPayment extends Model
{
    use HasFactory;

    /**
     * Status pembayaran infaq yang menunggu verifikasi.
     */
    public const STATUS_PENDING = 'PENDING';

    /**
     * Status pembayaran infaq yang sudah diverifikasi.
     */
    public const STATUS_VERIFIED = 'VERIFIED';

    protected $fillable = [
        'student_id',
        'recorded_by',
        'amount_berbagi',
        'amount_masjid',
        'payment_date',
        'status',
        'verified_by',
        'verified_at',
    ];

    protected $attributes = [
        'status' => self::STATUS_PENDING,
    ];

    /**
     * Menentukan cast atribut model.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount_berbagi' => 'decimal:2',
            'amount_masjid' => 'decimal:2',
            'payment_date' => 'date',
            'verified_at' => 'datetime',
        ];
    }

    /**
     * Relasi ke siswa pemilik pembayaran infaq.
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

    /**
     * Relasi ke user yang memverifikasi pembayaran.
     */
    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * Scope untuk hanya mengambil pembayaran yang sudah diverifikasi.
     */
    public function scopeVerified(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_VERIFIED);
    }

    /**
     * Scope untuk hanya mengambil pembayaran yang masih menunggu verifikasi.
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    /**
     * Menentukan apakah pembayaran masih menunggu verifikasi.
     */
    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    /**
     * Menentukan apakah pembayaran sudah diverifikasi.
     */
    public function isVerified(): bool
    {
        return $this->status === self::STATUS_VERIFIED;
    }
}
