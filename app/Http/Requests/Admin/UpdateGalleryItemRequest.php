<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Menangani validasi pembaruan item galeri kegiatan oleh admin.
 */
class UpdateGalleryItemRequest extends FormRequest
{
    /**
     * Menentukan apakah pengguna berhak mengirim request ini.
     */
    public function authorize(): bool
    {
        // Hanya admin yang boleh mengubah item galeri.
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * Mendapatkan aturan validasi untuk pembaruan item galeri.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:120'],
            'activity_date' => ['required', 'date'],
            'description' => ['required', 'string', 'max:1000'],
            // Foto bersifat opsional; jika diunggah tetap harus gambar dengan format dan ukuran yang valid.
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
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
            'title.required' => 'Judul kegiatan wajib diisi.',
            'title.max' => 'Judul kegiatan maksimal 120 karakter.',
            'activity_date.required' => 'Tanggal kegiatan wajib diisi.',
            'activity_date.date' => 'Tanggal kegiatan tidak valid.',
            'description.required' => 'Deskripsi kegiatan wajib diisi.',
            'description.max' => 'Deskripsi kegiatan maksimal 1000 karakter.',
            'image.image' => 'Foto kegiatan harus berupa gambar.',
            'image.mimes' => 'Format foto harus JPG, PNG, atau WEBP.',
            'image.max' => 'Ukuran foto maksimal 4 MB.',
        ];
    }
}
