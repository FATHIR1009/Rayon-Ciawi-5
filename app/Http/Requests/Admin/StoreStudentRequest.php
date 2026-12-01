<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStudentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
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
                Rule::unique('students', 'nis'),
                Rule::unique('users', 'username'),
            ],
            'name' => ['required', 'string', 'max:100'],
            'class' => ['required', 'string', 'max:50'],
            'position_id' => ['nullable', 'integer', 'exists:positions,id'],
            'bio' => ['nullable', 'string', 'max:150'],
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
            'nis.unique' => 'NIS sudah terdaftar atau dipakai akun lain.',
            'name.required' => 'Nama siswa wajib diisi.',
            'class.required' => 'Kelas wajib diisi.',
            'position_id.exists' => 'Jabatan yang dipilih tidak valid.',
            'bio.max' => 'Bio maksimal 150 karakter.',
        ];
    }
}
