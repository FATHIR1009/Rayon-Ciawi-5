<?php

namespace App\Http\Requests\Auth;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Menangani validasi dan pembatasan percobaan pada form login staf maupun siswa.
 */
class LoginRequest extends FormRequest
{
    /**
     * Menentukan apakah pengguna berhak mengirim request ini.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Mendapatkan aturan validasi yang berlaku untuk request login.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // Login siswa hanya memakai NIS, sedangkan staf memakai username.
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
     * Mendapatkan pesan kustom untuk error validasi.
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
     * Menentukan apakah request merupakan login siswa yang hanya memakai NIS.
     */
    public function isStudentLogin(): bool
    {
        return $this->input('mode', 'staff') === 'student';
    }

    /**
     * Menormalkan input sebelum proses validasi dijalankan.
     */
    protected function prepareForValidation(): void
    {
        // Rapikan spasi pada input login dan NIS serta pastikan mode selalu terisi.
        $this->merge([
            'mode' => $this->isStudentLogin() ? 'student' : 'staff',
            'login' => Str::of((string) $this->input('login'))->trim()->toString(),
            'nis' => Str::of((string) $this->input('nis'))->trim()->toString(),
        ]);
    }

    /**
     * Identifier yang dipakai untuk pembatasan laju percobaan login.
     */
    public function identifier(): string
    {
        return $this->isStudentLogin()
            ? (string) $this->input('nis')
            : (string) $this->input('login');
    }

    /**
     * Kunci throttle untuk percobaan login.
     */
    public function throttleKey(): string
    {
        return Str::transliterate(
            $this->mode().'|'.Str::lower($this->identifier()).'|'.$this->ip()
        );
    }

    /**
     * Label mode login yang dipakai di dalam kunci throttle.
     */
    public function mode(): string
    {
        return $this->isStudentLogin() ? 'student' : 'staff';
    }

    /**
     * Field error yang menerima pesan validasi.
     */
    public function errorField(): string
    {
        return $this->isStudentLogin() ? 'nis' : 'login';
    }

    /**
     * Memblokir request jika percobaan gagal sudah terlalu banyak.
     *
     * @throws ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        // Biarkan request lolos jika jumlah percobaan masih dalam batas aman.
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        // Ambil sisa waktu tunggu untuk ditampilkan pada pesan error.
        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            $this->errorField() => "Terlalu banyak percobaan login. Silakan coba lagi dalam {$seconds} detik.",
        ]);
    }

    /**
     * Mencatat percobaan login yang gagal.
     */
    public function hitRateLimiter(): void
    {
        RateLimiter::hit($this->throttleKey(), 60);
    }

    /**
     * Menghapus catatan percobaan gagal setelah login berhasil.
     */
    public function clearRateLimiter(): void
    {
        RateLimiter::clear($this->throttleKey());
    }
}
