<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Show the student's profile form.
     */
    public function edit(Request $request): View
    {
        $student = $request->user()->student()->with('position')->firstOrFail();

        return view('student.profile.edit', [
            'student' => $student,
        ]);
    }

    /**
     * Update the student's profile and, optionally, their password.
     */
    public function update(Request $request): RedirectResponse
    {
        $student = $request->user()->student()->firstOrFail();

        $data = $request->validate([
            'bio' => ['nullable', 'string', 'max:150'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'current_password' => ['nullable', 'required_with:password', 'current_password'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ], [
            'avatar.image' => 'Foto profil harus berupa gambar.',
            'avatar.mimes' => 'Format foto harus JPG, PNG, atau WEBP.',
            'avatar.max' => 'Ukuran foto maksimal 2 MB.',
            'bio.max' => 'Bio maksimal 150 karakter.',
            'current_password.required_with' => 'Masukkan password lama untuk mengganti password.',
            'current_password.current_password' => 'Password lama tidak sesuai.',
            'password.min' => 'Password baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        if ($request->hasFile('avatar')) {
            if ($student->avatar) {
                Storage::disk('public')->delete($student->avatar);
            }

            $data['avatar'] = $request->file('avatar')->store('avatars', 'public');
        }

        DB::transaction(function () use ($request, $student, $data) {
            $student->update([
                'bio' => $data['bio'] ?? null,
                'avatar' => $data['avatar'] ?? $student->avatar,
            ]);

            if (! empty($data['password'])) {
                // The User model casts "password" with "hashed", so store the raw value.
                $request->user()->update([
                    'password' => $data['password'],
                ]);
            }
        });

        return redirect()
            ->route('student.profile.edit')
            ->with('status', 'Profil berhasil diperbarui.');
    }
}
