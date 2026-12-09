<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Menangani validasi pengunggahan item galeri kegiatan baru oleh admin.
 */
class StoreGalleryItemRequest extends FormRequest
{
    /**
     * Menentukan apakah pengguna berhak mengirim request ini.
     */
    public function authorize(): bool
    {
        // Hanya admin yang boleh menambah item galeri.
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * Mendapatkan aturan validasi untuk item galeri baru.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:120'],
            'activity_date' => ['required', 'date'],
            'description' => ['required', 'string', 'max:1000'],
            // Foto wajib diunggah dan dibatasi pada format gambar tertentu dengan ukuran maksimal 4 MB.
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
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
            'image.required' => 'Foto kegiatan wajib diunggah.',
            'image.image' => 'Foto kegiatan harus berupa gambar.',
            'image.mimes' => 'Format foto harus JPG, PNG, atau WEBP.',
            'image.max' => 'Ukuran foto maksimal 4 MB.',
        ];
    }
}
