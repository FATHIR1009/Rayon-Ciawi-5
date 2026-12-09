<?php

namespace App\Providers;

use Illuminate\Auth\Middleware\RedirectIfAuthenticated;
use Illuminate\Http\Request;
use Illuminate\Support\ServiceProvider;

/**
 * Menyediakan pendaftaran dan konfigurasi layanan dasar aplikasi.
 */
class AppServiceProvider extends ServiceProvider
{
    /**
     * Mendaftarkan layanan aplikasi.
     */
    public function register(): void
    {
        //
    }

    /**
     * Menjalankan proses bootstrap layanan aplikasi.
     */
    public function boot(): void
    {
        // Arahkan pengguna yang sudah login ke dashboard sesuai role-nya.
        RedirectIfAuthenticated::redirectUsing(
            fn (Request $request) => $request->user()->dashboardUrl()
        );
    }
}
