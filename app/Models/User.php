<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Model akun pengguna beserta peran dan navigasi dashboard sesuai role.
 */
#[Fillable(['username', 'password', 'role'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Role admin sekolah.
     */
    public const ROLE_ADMIN = 'ADMIN';

    /**
     * Role bendahara.
     */
    public const ROLE_TREASURER = 'TREASURER';

    /**
     * Role siswa biasa.
     */
    public const ROLE_STUDENT = 'STUDENT';

    /**
     * Role sekretaris.
     */
    public const ROLE_SECRETARY = 'SECRETARY';

    /**
     * Role duta kebersihan.
     */
    public const ROLE_DUTA_KEBERSIHAN = 'DUTA_KEBERSIHAN';

    /**
     * Password awal akun siswa: NIS milik siswa itu sendiri.
     */
    public static function initialPasswordFor(string $nis): string
    {
        return $nis;
    }

    /**
     * Role yang terhubung ke profil siswa dan masuk menggunakan NIS.
     *
     * @var array<int, string>
     */
    public const STUDENT_ROLES = [
        self::ROLE_STUDENT,
        self::ROLE_TREASURER,
        self::ROLE_SECRETARY,
        self::ROLE_DUTA_KEBERSIHAN,
    ];

    /**
     * Menentukan cast atribut model.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    /**
     * Relasi ke profil siswa milik akun ini.
     */
    public function student(): HasOne
    {
        return $this->hasOne(Student::class);
    }

    /**
     * Relasi ke pembayaran kas yang dicatat oleh user ini.
     */
    public function recordedCashPayments(): HasMany
    {
        return $this->hasMany(CashPayment::class, 'recorded_by');
    }

    /**
     * Relasi ke pembayaran infaq yang dicatat oleh user ini.
     */
    public function recordedInfaqPayments(): HasMany
    {
        return $this->hasMany(InfaqPayment::class, 'recorded_by');
    }

    /**
     * Menentukan apakah akun ini admin.
     */
    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    /**
     * Menentukan apakah akun ini bendahara.
     */
    public function isTreasurer(): bool
    {
        return $this->role === self::ROLE_TREASURER;
    }

    /**
     * Menentukan apakah akun ini siswa biasa.
     */
    public function isStudent(): bool
    {
        return $this->role === self::ROLE_STUDENT;
    }

    /**
     * Menentukan apakah akun ini sekretaris.
     */
    public function isSecretary(): bool
    {
        return $this->role === self::ROLE_SECRETARY;
    }

    /**
     * Menentukan apakah akun ini duta kebersihan.
     */
    public function isDutaKebersihan(): bool
    {
        return $this->role === self::ROLE_DUTA_KEBERSIHAN;
    }

    /**
     * Menentukan apakah akun masuk melalui tab siswa (NIS).
     */
    public function isStudentAccount(): bool
    {
        return in_array($this->role, self::STUDENT_ROLES, true);
    }

    /**
     * URL dashboard yang sesuai dengan role pengguna.
     */
    public function dashboardUrl(): string
    {
        return match ($this->role) {
            self::ROLE_ADMIN => route('admin.dashboard'),
            self::ROLE_TREASURER => route('treasurer.dashboard'),
            self::ROLE_SECRETARY => route('secretary.dashboard'),
            self::ROLE_DUTA_KEBERSIHAN => route('duta.dashboard'),
            default => route('student.dashboard'),
        };
    }
}
