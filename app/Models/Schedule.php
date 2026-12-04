<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Schedule extends Model
{
    use HasFactory;

    /**
     * Pickets are scheduled from Monday to Friday.
     *
     * @var array<int, string>
     */
    public const PICKET_DAYS = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'];

    /**
     * Available day labels, in display order. Legacy monthly bathroom
     * schedules are kept visible until they are imported again.
     *
     * @var array<int, string>
     */
    public const DAYS = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu', 'Bulanan'];

    public const TYPE_RAYON = 'RAYON';

    public const TYPE_BATHROOM = 'BATHROOM';

    public const TYPES = [
        self::TYPE_RAYON => 'Piket Rayon',
        self::TYPE_BATHROOM => 'Piket WC',
    ];

    protected $fillable = [
        'type',
        'day',
        'task_type',
        'location_detail',
    ];

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'schedule_students')->withTimestamps();
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(PicketAttendance::class);
    }

    /**
     * Limit the query to rayon pickets.
     */
    public function scopeRayon(Builder $query): Builder
    {
        return $query->where('type', self::TYPE_RAYON);
    }

    /**
     * Limit the query to bathroom pickets.
     */
    public function scopeBathroom(Builder $query): Builder
    {
        return $query->where('type', self::TYPE_BATHROOM);
    }

    public function isRayon(): bool
    {
        return $this->type === self::TYPE_RAYON;
    }

    public function isBathroom(): bool
    {
        return $this->type === self::TYPE_BATHROOM;
    }
}
