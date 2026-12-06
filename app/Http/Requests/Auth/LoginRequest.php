<?php

namespace App\Http\Requests\Auth;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        if ($this->isStudentLogin()) {
            return [
                'nis' => ['required', 'string', 'max:20'],
                'password' => ['required', 'string'],
            ];
        }

        return [
            'login' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nis.required' => 'NIS wajib diisi.',
            'nis.max' => 'NIS maksimal 20 karakter.',
            'login.required' => 'Username wajib diisi.',
            'login.max' => 'Username maksimal 50 karakter.',
            'password.required' => 'Password wajib diisi.',
        ];
    }

    /**
     * Determine whether the request is a student (NIS only) login.
     */
    public function isStudentLogin(): bool
    {
        return $this->input('mode', 'staff') === 'student';
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'mode' => $this->isStudentLogin() ? 'student' : 'staff',
            'login' => Str::of((string) $this->input('login'))->trim()->toString(),
            'nis' => Str::of((string) $this->input('nis'))->trim()->toString(),
        ]);
    }

    /**
     * Identifier used for rate limiting.
     */
    public function identifier(): string
    {
        return $this->isStudentLogin()
            ? (string) $this->input('nis')
            : (string) $this->input('login');
    }

    /**
     * Throttle key for the login attempt.
     */
    public function throttleKey(): string
    {
        return Str::transliterate(
            $this->mode().'|'.Str::lower($this->identifier()).'|'.$this->ip()
        );
    }

    /**
     * Login mode label used inside the throttle key.
     */
    public function mode(): string
    {
        return $this->isStudentLogin() ? 'student' : 'staff';
    }

    /**
     * Error field that should receive the validation message.
     */
    public function errorField(): string
    {
        return $this->isStudentLogin() ? 'nis' : 'login';
    }

    /**
     * Block the request when there are too many failed attempts.
     *
     * @throws ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            $this->errorField() => "Terlalu banyak percobaan login. Silakan coba lagi dalam {$seconds} detik.",
        ]);
    }

    /**
     * Record a failed login attempt.
     */
    public function hitRateLimiter(): void
    {
        RateLimiter::hit($this->throttleKey(), 60);
    }

    /**
     * Clear failed attempts after a successful login.
     */
    public function clearRateLimiter(): void
    {
        RateLimiter::clear($this->throttleKey());
    }
}
