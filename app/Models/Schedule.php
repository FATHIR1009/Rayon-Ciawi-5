<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Schedule extends Model
{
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
