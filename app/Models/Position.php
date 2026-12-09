<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Model jabatan siswa, misalnya bendahara atau sekretaris.
 */
class Position extends Model
{
    use HasFactory;

    protected $fillable = ['name'];

    /**
     * Relasi ke siswa yang menjabat posisi ini.
     */
    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    /**
     * Menentukan role akun yang sesuai dengan nama posisi tertentu.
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
     * Menentukan apakah nama posisi tertentu merupakan bendahara.
     */
    public static function isBendaharaName(?string $name): bool
    {
        return Str::contains(Str::lower((string) $name), 'bendahara');
    }

    /**
     * Menentukan apakah posisi ini merupakan bendahara.
     */
    public function isBendahara(): bool
    {
        return self::isBendaharaName($this->name);
    }

    /**
     * Menentukan apakah nama posisi tertentu merupakan sekretaris.
     */
    public static function isSekretarisName(?string $name): bool
    {
        return Str::contains(Str::lower((string) $name), 'sekretaris');
    }

    /**
     * Menentukan apakah posisi ini merupakan sekretaris.
     */
    public function isSekretaris(): bool
    {
        return self::isSekretarisName($this->name);
    }

    /**
     * Menentukan apakah nama posisi tertentu dikelola oleh admin.
     */
    public static function isAdminControlledName(?string $name): bool
    {
        return self::isBendaharaName($name) || self::isSekretarisName($name);
    }

    /**
     * Menentukan apakah posisi ini dikelola oleh admin.
     */
    public function isAdminControlled(): bool
    {
        return self::isAdminControlledName($this->name);
    }
}
