<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Menangani validasi dan pembatasan percobaan pada form login.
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
     * @return array<string, array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'identifier' => ['required', 'string', 'max:50'],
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
            'identifier.required' => 'NIS atau username wajib diisi.',
            'identifier.max' => 'NIS atau username maksimal 50 karakter.',
            'password.required' => 'Password wajib diisi.',
        ];
    }

    /**
     * Menormalkan input sebelum proses validasi dijalankan.
     */
    protected function prepareForValidation(): void
    {
        // Rapikan spasi pada identifier sebelum validasi dan autentikasi.
        $this->merge([
            'identifier' => Str::of((string) $this->input('identifier'))->trim()->toString(),
        ]);
    }

    /**
     * Identifier yang dipakai untuk pembatasan laju percobaan login.
     */
    public function identifier(): string
    {
        return (string) $this->input('identifier');
    }

    /**
     * Kunci throttle untuk percobaan login.
     */
    public function throttleKey(): string
    {
        // Gabungkan identitas dan alamat IP agar semua percobaan memakai batas yang sama.
        return Str::transliterate(
            Str::lower($this->identifier()).'|'.$this->ip()
        );
    }

    /**
     * Field error yang menerima pesan validasi.
     */
    public function errorField(): string
    {
        return 'identifier';
    }

    /**
     * Memblokir request jika percobaan gagal sudah terlalu banyak.
     *
     * @throws ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        // Lanjutkan autentikasi selama jumlah percobaan belum melewati batas.
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        // Tampilkan waktu tunggu yang tersisa sebelum percobaan berikutnya.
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
