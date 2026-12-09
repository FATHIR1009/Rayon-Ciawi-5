<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Model konfigurasi rotasi tugas rayon beserta matriksnya.
 */
class RayonRotation extends Model
{
    protected $fillable = [
        'starts_at',
        'matrix',
    ];

    /**
     * Menentukan cast atribut model.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_at' => 'date',
            'matrix' => 'array',
        ];
    }
}
