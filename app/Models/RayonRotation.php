<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RayonRotation extends Model
{
    protected $fillable = [
        'starts_at',
        'matrix',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'date',
            'matrix' => 'array',
        ];
    }
}
