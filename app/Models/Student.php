<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Model data siswa beserta relasi ke akun, jabatan, dan pembayarannya.
 */
class Student extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'position_id',
        'nis',
        'name',
        'class',
        'avatar',
        'bio',
    ];

    /**
     * Relasi ke akun user milik siswa.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Relasi ke jabatan siswa.
     */
    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }

    /**
     * Relasi ke pembayaran kas siswa.
     */
    public function cashPayments(): HasMany
    {
        return $this->hasMany(CashPayment::class);
    }

    /**
     * Relasi ke pembayaran infaq siswa.
     */
    public function infaqPayments(): HasMany
    {
        return $this->hasMany(InfaqPayment::class);
    }

    /**
     * Relasi ke jadwal piket yang diikuti siswa.
     */
    public function schedules(): BelongsToMany
    {
        return $this->belongsToMany(Schedule::class, 'schedule_students')
            ->withPivot('position')
            ->withTimestamps();
    }
}
