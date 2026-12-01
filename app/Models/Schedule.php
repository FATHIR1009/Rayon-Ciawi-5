<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Schedule extends Model
{
    use HasFactory;

    /**
     * Available day labels, in display order.
     */
    public const DAYS = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu', 'Bulanan'];

    protected $fillable = [
        'day',
        'task_type',
        'location_detail',
    ];

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'schedule_students')->withTimestamps();
    }
}
