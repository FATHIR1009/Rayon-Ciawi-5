<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    /**
     * Show the login form.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Authenticate the user using either username or NIS.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->ensureIsNotRateLimited();

        $identifier = (string) $request->input('login');

        $user = User::query()
            ->where('username', $identifier)
            ->orWhereHas('student', fn ($query) => $query->where('nis', $identifier))
            ->first();

        $credentials = [
            'username' => $user?->username,
            'password' => (string) $request->input('password'),
        ];

        if (! $user || ! Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->hitRateLimiter();

            throw ValidationException::withMessages([
                'login' => 'Username/NIS atau password salah.',
            ]);
        }

        $request->clearRateLimiter();
        $request->session()->regenerate();

        return redirect()->to($request->user()->dashboardUrl());
    }

    /**
     * Log the user out of the application.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
