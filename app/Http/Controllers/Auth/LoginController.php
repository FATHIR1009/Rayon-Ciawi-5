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
     * Memproses autentikasi menggunakan NIS siswa atau username staf.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        // Pastikan jumlah percobaan login belum melewati batas.
        $request->ensureIsNotRateLimited();

        $user = $this->resolveUser($request);

        $request->clearRateLimiter();
        // Ganti ID sesi setelah login untuk mencegah penyalahgunaan sesi lama.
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
     * Mencari akun siswa berdasarkan NIS, membuat akun bila belum ada, lalu memeriksa password.
     *
     * @throws ValidationException
     */
    private function resolveStudentUser(LoginRequest $request): User
    {
        // Cari NIS siswa sekaligus muat relasi akun dan posisinya.
        $student = Student::query()
            ->with(['user', 'position'])
            ->where('nis', $request->identifier())
            ->first();

        if (! $student) {
            $request->hitRateLimiter();

            throw ValidationException::withMessages([
                'identifier' => 'NIS/username atau password salah.',
            ]);
        }

        $user = $student->user;

        // Buat akun login otomatis bagi siswa yang belum memiliki akun.
        if (! $user) {
            // Buat akun dan tautkan ke profil siswa sebagai satu transaksi.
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
                'identifier' => 'NIS/username atau password salah.',
            ]);
        }

        Auth::login($user, $request->boolean('remember'));

        return $user;
    }

    /**
     * Mencari akun melalui NIS atau username dan menolak identitas yang mengarah ke dua akun.
     *
     * @throws ValidationException
     */
    private function resolveUser(LoginRequest $request): User
    {
        $identifier = $request->identifier();

        // Periksa kedua sumber identitas sebelum memilih jalur autentikasi.
        $student = Student::query()
            ->with(['user', 'position'])
            ->where('nis', $identifier)
            ->first();

        $user = User::query()->where('username', $identifier)->first();

        // Tolak bentrok agar satu identitas tidak dapat memilih akun secara ambigu.
        if ($student && $user && (! $student->user || ! $student->user->is($user))) {
            $request->hitRateLimiter();

            throw ValidationException::withMessages([
                'identifier' => 'NIS/username atau password salah.',
            ]);
        }

        // NIS siswa tetap memakai aturan akun siswa, termasuk pembuatan akun awal.
        if ($student) {
            return $this->resolveStudentUser($request);
        }

        // Susun kredensial username untuk diperiksa oleh Auth::attempt.
        $credentials = [
            'username' => $user?->username,
            'password' => (string) $request->input('password'),
        ];

        if (! $user || ! Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->hitRateLimiter();

            throw ValidationException::withMessages([
                'identifier' => 'NIS/username atau password salah.',
            ]);
        }

        // Akun siswa tetap harus cocok dengan profil NIS-nya.
        if ($user->isStudentAccount()) {
            Auth::logout();
            $request->hitRateLimiter();

            throw ValidationException::withMessages([
                'identifier' => 'NIS/username atau password salah.',
            ]);
        }

        return $user;
    }
}
