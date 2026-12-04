<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\FinanceController as AdminFinanceController;
use App\Http\Controllers\Admin\PositionController as AdminPositionController;
use App\Http\Controllers\Admin\ScheduleController as AdminScheduleController;
use App\Http\Controllers\Admin\StudentController as AdminStudentController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Student\DashboardController as StudentDashboardController;
use App\Http\Controllers\Student\FinanceController as StudentFinanceController;
use App\Http\Controllers\Student\InfaqController as StudentInfaqController;
use App\Http\Controllers\Student\ProfileController as StudentProfileController;
use App\Http\Controllers\Student\ScheduleController as StudentScheduleController;
use App\Http\Controllers\Treasurer\CashPaymentController;
use App\Http\Controllers\Treasurer\DashboardController as TreasurerDashboardController;
use App\Http\Controllers\Treasurer\InfaqPaymentController;
use App\Http\Controllers\Treasurer\ReportController as TreasurerReportController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);
});

Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'role:ADMIN'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

        Route::resource('students', AdminStudentController::class)->except('show');
        Route::resource('positions', AdminPositionController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('schedules', AdminScheduleController::class)->only(['index', 'store', 'update', 'destroy']);

        Route::get('/finance', [AdminFinanceController::class, 'index'])->name('finance.index');
        Route::get('/finance/export-pdf', [AdminFinanceController::class, 'exportPdf'])->name('finance.export-pdf');
    });

Route::middleware(['auth', 'role:TREASURER'])
    ->prefix('treasurer')
    ->name('treasurer.')
    ->group(function () {
        Route::get('/dashboard', [TreasurerDashboardController::class, 'index'])->name('dashboard');

        Route::get('/cash-payments', [CashPaymentController::class, 'index'])->name('cash.index');
        Route::post('/cash-payments', [CashPaymentController::class, 'store'])->name('cash.store');
        Route::delete('/cash-payments/{cashPayment}', [CashPaymentController::class, 'destroy'])->name('cash.destroy');

        Route::get('/infaq-payments', [InfaqPaymentController::class, 'index'])->name('infaq.index');
        Route::post('/infaq-payments', [InfaqPaymentController::class, 'store'])->name('infaq.store');
        Route::patch('/infaq-payments/{infaqPayment}/verify', [InfaqPaymentController::class, 'verify'])->name('infaq.verify');
        Route::delete('/infaq-payments/{infaqPayment}', [InfaqPaymentController::class, 'destroy'])->name('infaq.destroy');

        Route::get('/reports', [TreasurerReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/export', [TreasurerReportController::class, 'export'])->name('reports.export');
    });

Route::middleware(['auth', 'role:STUDENT'])
    ->prefix('student')
    ->name('student.')
    ->group(function () {
        Route::get('/dashboard', [StudentDashboardController::class, 'index'])->name('dashboard');
    });

Route::middleware(['auth', 'role:STUDENT,TREASURER'])
    ->prefix('student')
    ->name('student.')
    ->group(function () {
        Route::get('/schedule', [StudentScheduleController::class, 'index'])->name('schedule.index');

        Route::get('/finance', [StudentFinanceController::class, 'index'])->name('finance.index');

        Route::post('/infaq', [StudentInfaqController::class, 'store'])->name('infaq.store');
        Route::put('/infaq/{infaqPayment}', [StudentInfaqController::class, 'update'])->name('infaq.update');
        Route::delete('/infaq/{infaqPayment}', [StudentInfaqController::class, 'destroy'])->name('infaq.destroy');

        Route::get('/profile', [StudentProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profile', [StudentProfileController::class, 'update'])->name('profile.update');
    });
