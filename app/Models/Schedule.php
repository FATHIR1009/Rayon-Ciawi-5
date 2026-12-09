<?php

namespace App\Models;

use App\Support\PicketDay;
use App\Support\PicketWeek;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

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
        return $this->belongsToMany(Student::class, 'schedule_students')
            ->withPivot('position')
            ->withTimestamps();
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

    /**
     * Resolve the rotating rayon task for a student.
     */
    public function taskFor(Student $student, CarbonInterface|string|null $date = null): ?string
    {
        return $this->taskForPosition($student->pivot?->position, $date);
    }

    /**
     * Resolve the rotating rayon task for a pivot position.
     */
    public function taskForPosition(?int $position, CarbonInterface|string|null $date = null): ?string
    {
        if (! $this->isRayon() || ! $position) {
            return null;
        }

        return PicketWeek::taskFor((int) $position, $date ?? PicketDay::today());
    }

    /**
     * Group schedules by day, attach the date within the focused picket week,
     * and drop weekdays that have already passed.
     *
     * @param  Collection<int, Schedule>  $schedules
     * @return Collection<int, array{day: string, date: ?CarbonImmutable, schedules: Collection<int, Schedule>}>
     */
    public static function groupedByNearestDay(Collection $schedules): Collection
    {
        return $schedules
            ->groupBy('day')
            ->map(fn (Collection $daySchedules, string $day) => [
                'day' => $day,
                'date' => PicketDay::dateForDay($day),
                'schedules' => $daySchedules
                    ->sortBy(fn (Schedule $schedule) => $schedule->isRayon() ? 0 : 1)
                    ->values(),
            ])
            ->filter(fn (array $group) => $group['date'] === null || ! $group['date']->lt(PicketDay::today()))
            ->sortBy(fn (array $group) => $group['date']?->timestamp ?? PHP_INT_MAX)
            ->values();
    }

    /**
     * Group schedules by picket type, then by the nearest date of each weekday.
     *
     * @param  Collection<int, Schedule>  $schedules
     * @return array<string, Collection<int, array{day: string, date: ?CarbonImmutable, schedules: Collection<int, Schedule>}>>
     */
    public static function groupedByTypeAndNearestDay(Collection $schedules): array
    {
        return collect(self::TYPES)
            ->map(fn (string $label, string $type) => self::groupedByNearestDay(
                $schedules->where('type', $type)->values()
            ))
            ->all();
    }
}
