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

/**
 * Model jadwal piket rayon maupun piket WC.
 */
class Schedule extends Model
{
    use HasFactory;

    /**
     * Piket dijadwalkan dari Senin sampai Jumat.
     *
     * @var array<int, string>
     */
    public const PICKET_DAYS = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'];

    /**
     * Label hari yang tersedia sesuai urutan tampil. Jadwal WC bulanan lama
     * tetap ditampilkan sampai diimpor ulang.
     *
     * @var array<int, string>
     */
    public const DAYS = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu', 'Bulanan'];

    /**
     * Tipe jadwal piket rayon.
     */
    public const TYPE_RAYON = 'RAYON';

    /**
     * Tipe jadwal piket WC.
     */
    public const TYPE_BATHROOM = 'BATHROOM';

    /**
     * Pemetaan tipe jadwal ke label tampilannya.
     */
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

    /**
     * Relasi ke siswa yang ditugaskan pada jadwal ini.
     */
    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'schedule_students')
            ->withPivot('position')
            ->withTimestamps();
    }

    /**
     * Relasi ke absensi yang tercatat untuk jadwal ini.
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(PicketAttendance::class);
    }

    /**
     * Membatasi query hanya pada piket rayon.
     */
    public function scopeRayon(Builder $query): Builder
    {
        return $query->where('type', self::TYPE_RAYON);
    }

    /**
     * Membatasi query hanya pada piket WC.
     */
    public function scopeBathroom(Builder $query): Builder
    {
        return $query->where('type', self::TYPE_BATHROOM);
    }

    /**
     * Menentukan apakah jadwal ini bertipe piket rayon.
     */
    public function isRayon(): bool
    {
        return $this->type === self::TYPE_RAYON;
    }

    /**
     * Menentukan apakah jadwal ini bertipe piket WC.
     */
    public function isBathroom(): bool
    {
        return $this->type === self::TYPE_BATHROOM;
    }

    /**
     * Menentukan tugas rayon yang berotasi untuk seorang siswa.
     */
    public function taskFor(Student $student, CarbonInterface|string|null $date = null): ?string
    {
        return $this->taskForPosition($student->pivot?->position, $date);
    }

    /**
     * Menentukan tugas rayon yang berotasi untuk sebuah posisi pivot.
     */
    public function taskForPosition(?int $position, CarbonInterface|string|null $date = null): ?string
    {
        if (! $this->isRayon() || ! $position) {
            return null;
        }

        return PicketWeek::taskFor((int) $position, $date ?? PicketDay::today());
    }

    /**
     * Mengelompokkan jadwal per hari, menyertakan tanggal dalam minggu piket
     * yang sedang fokus, dan membuang hari kerja yang sudah terlewati.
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
            // Pertahankan grup tanpa tanggal, buang tanggal yang sudah lewat.
            ->filter(fn (array $group) => $group['date'] === null || ! $group['date']->lt(PicketDay::today()))
            ->sortBy(fn (array $group) => $group['date']?->timestamp ?? PHP_INT_MAX)
            ->values();
    }

    /**
     * Mengelompokkan jadwal per tipe piket, lalu per tanggal terdekat tiap hari.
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
