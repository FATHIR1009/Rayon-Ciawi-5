<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Menangani validasi penambahan data siswa baru oleh admin.
 */
class StoreStudentRequest extends FormRequest
{
    /**
     * Menentukan apakah pengguna berhak mengirim request ini.
     */
    public function authorize(): bool
    {
        // Hanya admin yang boleh menambah data siswa.
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * Mendapatkan aturan validasi untuk penambahan siswa.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nis' => [
                'required',
                'string',
                'max:20',
                // NIS harus unik di tabel siswa sekaligus tidak bentrok dengan username akun.
                Rule::unique('students', 'nis'),
                Rule::unique('users', 'username'),
            ],
            'name' => ['required', 'string', 'max:100'],
            'class' => ['required', 'string', 'max:50'],
            'bio' => ['nullable', 'string', 'max:150'],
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
            'nis.unique' => 'NIS sudah terdaftar atau dipakai akun lain.',
            'name.required' => 'Nama siswa wajib diisi.',
            'class.required' => 'Kelas wajib diisi.',
            'bio.max' => 'Bio maksimal 150 karakter.',
        ];
    }
}
