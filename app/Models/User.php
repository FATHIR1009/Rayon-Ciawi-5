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

#[Fillable(['username', 'password', 'role'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'ADMIN';

    public const ROLE_TREASURER = 'TREASURER';

    public const ROLE_STUDENT = 'STUDENT';

    public const ROLE_SECRETARY = 'SECRETARY';

    public const ROLE_DUTA_KEBERSIHAN = 'DUTA_KEBERSIHAN';

    /**
     * Initial password for a student account: the student's own NIS.
     */
    public static function initialPasswordFor(string $nis): string
    {
        return $nis;
    }

    /**
     * Roles that are attached to a student profile and sign in using a NIS.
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
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    public function student(): HasOne
    {
        return $this->hasOne(Student::class);
    }

    public function recordedCashPayments(): HasMany
    {
        return $this->hasMany(CashPayment::class, 'recorded_by');
    }

    public function recordedInfaqPayments(): HasMany
    {
        return $this->hasMany(InfaqPayment::class, 'recorded_by');
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isTreasurer(): bool
    {
        return $this->role === self::ROLE_TREASURER;
    }

    public function isStudent(): bool
    {
        return $this->role === self::ROLE_STUDENT;
    }

    public function isSecretary(): bool
    {
        return $this->role === self::ROLE_SECRETARY;
    }

    public function isDutaKebersihan(): bool
    {
        return $this->role === self::ROLE_DUTA_KEBERSIHAN;
    }

    /**
     * Determine whether the account signs in through the student (NIS) tab.
     */
    public function isStudentAccount(): bool
    {
        return in_array($this->role, self::STUDENT_ROLES, true);
    }

    /**
     * Dashboard URL that matches the user's role.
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
