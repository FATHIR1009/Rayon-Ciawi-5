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

/**
 * Menangani proses login dan logout untuk siswa maupun staf rayon.
 */
class LoginController extends Controller
{
    /**
     * Menampilkan formulir login.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Memproses autentikasi: siswa masuk memakai NIS, sedangkan staf memakai username dan password.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        // Pastikan percobaan login belum melewati batas (rate limiting).
        $request->ensureIsNotRateLimited();

        // Pilih alur autentikasi sesuai tab login yang dipakai pengguna.
        $user = $request->isStudentLogin()
            ? $this->resolveStudentUser($request)
            : $this->resolveStaffUser($request);

        $request->clearRateLimiter();
        // Regenerasi sesi untuk mencegah session fixation setelah login berhasil.
        $request->session()->regenerate();

        return redirect()->to($user->dashboardUrl());
    }

    /**
     * Mengeluarkan pengguna dari aplikasi dan mengakhiri sesinya.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        // Hapus data sesi lama lalu buat ulang token CSRF.
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    /**
     * Mencari akun siswa berdasarkan NIS, membuat akun bila belum ada, lalu memverifikasi password.
     *
     * @throws ValidationException
     */
    private function resolveStudentUser(LoginRequest $request): User
    {
        // Cari siswa lewat NIS sekaligus memuat relasi akun dan posisinya (eager loading).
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

        // Buat akun login otomatis bagi siswa yang belum memiliki akun.
        if (! $user) {
            // Simpan akun baru dan tautkan ke siswa dalam satu transaction.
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

        // Pastikan akun benar-benar akun siswa dan password yang dimasukkan cocok.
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
     * Memvalidasi username dan password staf lalu memastikan akun tersebut bukan akun siswa.
     *
     * @throws ValidationException
     */
    private function resolveStaffUser(LoginRequest $request): User
    {
        $identifier = $request->string('login')->toString();

        $user = User::query()->where('username', $identifier)->first();

        // Susun kredensial yang akan diperiksa oleh Auth::attempt.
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

        // Akun siswa tidak boleh masuk melalui jalur staf.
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
