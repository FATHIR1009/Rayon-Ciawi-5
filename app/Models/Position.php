<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Position extends Model
{
    use HasFactory;

    protected $fillable = ['name'];

    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    /**
     * Resolve the account role that belongs to the given position name.
     */
    public static function roleForName(?string $name): string
    {
        $name = Str::lower((string) $name);

        return match (true) {
            Str::contains($name, 'bendahara') => User::ROLE_TREASURER,
            Str::contains($name, 'sekretaris') => User::ROLE_SECRETARY,
            Str::contains($name, 'kebersihan') => User::ROLE_DUTA_KEBERSIHAN,
            Str::contains($name, 'adiwiyata') => User::ROLE_DUTA_KEBERSIHAN,
            default => User::ROLE_STUDENT,
        };
    }

    /**
     * Determine whether the given position name belongs to a treasurer.
     */
    public static function isBendaharaName(?string $name): bool
    {
        return Str::contains(Str::lower((string) $name), 'bendahara');
    }

    public function isBendahara(): bool
    {
        return self::isBendaharaName($this->name);
    }
}
