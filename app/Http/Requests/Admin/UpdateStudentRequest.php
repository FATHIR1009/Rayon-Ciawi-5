<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Menangani validasi pembaruan data siswa oleh admin.
 */
class UpdateStudentRequest extends FormRequest
{
    /**
     * Menentukan apakah pengguna berhak mengirim request ini.
     */
    public function authorize(): bool
    {
        // Hanya admin yang boleh mengubah data siswa.
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * Mendapatkan aturan validasi untuk pembaruan siswa.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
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
            'name.required' => 'Nama siswa wajib diisi.',
            'class.required' => 'Kelas wajib diisi.',
            'bio.max' => 'Bio maksimal 150 karakter.',
        ];
    }
}
