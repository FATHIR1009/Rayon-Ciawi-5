<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
     * Update the student's profile.
     */
    public function update(Request $request): RedirectResponse
    {
        $student = $request->user()->student()->firstOrFail();

        $data = $request->validate([
            'bio' => ['nullable', 'string', 'max:150'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'avatar.image' => 'Foto profil harus berupa gambar.',
            'avatar.mimes' => 'Format foto harus JPG, PNG, atau WEBP.',
            'avatar.max' => 'Ukuran foto maksimal 2 MB.',
            'bio.max' => 'Bio maksimal 150 karakter.',
        ]);

        if ($request->hasFile('avatar')) {
            if ($student->avatar) {
                Storage::disk('public')->delete($student->avatar);
            }

            $data['avatar'] = $request->file('avatar')->store('avatars', 'public');
        }

        $student->update([
            'bio' => $data['bio'] ?? null,
            'avatar' => $data['avatar'] ?? $student->avatar,
        ]);

        return redirect()
            ->route('student.profile.edit')
            ->with('status', 'Profil berhasil diperbarui.');
    }
}
