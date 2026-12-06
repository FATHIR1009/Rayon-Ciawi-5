<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\Position;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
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
     * Authenticate a student by NIS, or a staff member by username and password.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->ensureIsNotRateLimited();

        $user = $request->isStudentLogin()
            ? $this->resolveStudentUser($request)
            : $this->resolveStaffUser($request);

        $request->clearRateLimiter();
        $request->session()->regenerate();

        return redirect()->to($user->dashboardUrl());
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

    /**
     * Find the student account that belongs to the given NIS.
     *
     * @throws ValidationException
     */
    private function resolveStudentUser(LoginRequest $request): User
    {
        $student = Student::query()
            ->with(['user', 'position'])
            ->where('nis', $request->string('nis')->toString())
            ->first();

        if (! $student) {
            $request->hitRateLimiter();

            throw ValidationException::withMessages([
                'nis' => 'NIS atau password salah.',
            ]);
        }

        $user = $student->user;

        if (! $user) {
            $user = DB::transaction(function () use ($student) {
                $user = User::create([
                    'username' => $student->nis,
                    'password' => User::initialPasswordFor($student->nis),
                    'role' => Position::roleForName($student->position?->name),
                ]);

                $student->update(['user_id' => $user->id]);

                return $user;
            });
        }

        if (! $user->isStudentAccount() || ! Hash::check((string) $request->input('password'), $user->password)) {
            $request->hitRateLimiter();

            throw ValidationException::withMessages([
                'nis' => 'NIS atau password salah.',
            ]);
        }

        Auth::login($user, $request->boolean('remember'));

        return $user;
    }

    /**
     * Validate a staff username and password.
     *
     * @throws ValidationException
     */
    private function resolveStaffUser(LoginRequest $request): User
    {
        $identifier = $request->string('login')->toString();

        $user = User::query()->where('username', $identifier)->first();

        $credentials = [
            'username' => $user?->username,
            'password' => (string) $request->input('password'),
        ];

        if (! $user || ! Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->hitRateLimiter();

            throw ValidationException::withMessages([
                'login' => 'Username atau password salah.',
            ]);
        }

        if ($user->isStudentAccount()) {
            Auth::logout();
            $request->hitRateLimiter();

            throw ValidationException::withMessages([
                'login' => 'Akun siswa harus masuk melalui tab Siswa menggunakan NIS.',
            ]);
        }

        return $user;
    }
}
