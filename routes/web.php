<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\FinanceController as AdminFinanceController;
use App\Http\Controllers\Admin\GalleryController as AdminGalleryController;
use App\Http\Controllers\Admin\PositionController as AdminPositionController;
use App\Http\Controllers\Admin\ScheduleController as AdminScheduleController;
use App\Http\Controllers\Admin\StudentController as AdminStudentController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Duta\DashboardController as DutaDashboardController;
use App\Http\Controllers\Duta\PicketReportController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Reports\PicketHistoryController;
use App\Http\Controllers\Secretary\DashboardController as SecretaryDashboardController;
use App\Http\Controllers\Secretary\ScheduleController as SecretaryScheduleController;
use App\Http\Controllers\Secretary\StructureController as SecretaryStructureController;
use App\Http\Controllers\Student\DashboardController as StudentDashboardController;
use App\Http\Controllers\Student\FinanceController as StudentFinanceController;
use App\Http\Controllers\Student\InfaqController as StudentInfaqController;
use App\Http\Controllers\Student\ProfileController as StudentProfileController;
use App\Http\Controllers\Student\ScheduleController as StudentScheduleController;
use App\Http\Controllers\Treasurer\CashExpenseController;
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

        Route::get('/students/data', [AdminStudentController::class, 'data'])->name('students.data');

        Route::resource('students', AdminStudentController::class)->except('show');

        Route::get('/positions', [AdminPositionController::class, 'index'])->name('positions.index');
        Route::put('/positions/bendahara', [AdminPositionController::class, 'updateBendahara'])->name('positions.bendahara');
        Route::put('/positions/sekretaris', [AdminPositionController::class, 'updateSekretaris'])->name('positions.sekretaris');
        Route::post('/positions', [AdminPositionController::class, 'store'])->name('positions.store');
        Route::put('/positions/members/{student}', [AdminPositionController::class, 'updateMember'])->name('positions.members.update');
        Route::put('/positions/{position}', [AdminPositionController::class, 'update'])->name('positions.update');
        Route::delete('/positions/{position}', [AdminPositionController::class, 'destroy'])->name('positions.destroy');

        Route::get('/schedules', [AdminScheduleController::class, 'index'])->name('schedules.index');

        Route::resource('galleries', AdminGalleryController::class)->except('show');

        Route::get('/picket-reports', [PicketHistoryController::class, 'index'])->name('picket-reports.index');

        Route::get('/finance', [AdminFinanceController::class, 'index'])->name('finance.index');
        Route::get('/finance/recap/data', [AdminFinanceController::class, 'recapData'])->name('finance.data.recap');
        Route::get('/finance/cash/data', [AdminFinanceController::class, 'cashData'])->name('finance.data.cash');
        Route::get('/finance/infaq/data', [AdminFinanceController::class, 'infaqData'])->name('finance.data.infaq');
        Route::get('/finance/export-pdf', [AdminFinanceController::class, 'exportPdf'])->name('finance.export-pdf');
    });

Route::middleware(['auth', 'role:TREASURER'])
    ->prefix('treasurer')
    ->name('treasurer.')
    ->group(function () {
        Route::get('/dashboard', [TreasurerDashboardController::class, 'index'])->name('dashboard');

        Route::get('/cash-payments', [CashPaymentController::class, 'index'])->name('cash.index');
        Route::get('/cash-payments/data', [CashPaymentController::class, 'paymentsData'])->name('cash.data.payments');
        Route::post('/cash-payments', [CashPaymentController::class, 'store'])->name('cash.store');
        Route::delete('/cash-payments/{cashPayment}', [CashPaymentController::class, 'destroy'])->name('cash.destroy');

        Route::get('/cash-expenses/data', [CashExpenseController::class, 'expensesData'])->name('cash.data.expenses');
        Route::post('/cash-expenses', [CashExpenseController::class, 'store'])->name('cash-expenses.store');
        Route::delete('/cash-expenses/{cashExpense}', [CashExpenseController::class, 'destroy'])->name('cash-expenses.destroy');

        Route::get('/infaq-payments', [InfaqPaymentController::class, 'index'])->name('infaq.index');
        Route::get('/infaq-payments/data', [InfaqPaymentController::class, 'data'])->name('infaq.data');
        Route::post('/infaq-payments', [InfaqPaymentController::class, 'store'])->name('infaq.store');
        Route::patch('/infaq-payments/{infaqPayment}/verify', [InfaqPaymentController::class, 'verify'])->name('infaq.verify');
        Route::delete('/infaq-payments/{infaqPayment}', [InfaqPaymentController::class, 'destroy'])->name('infaq.destroy');

        Route::get('/reports', [TreasurerReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/data', [TreasurerReportController::class, 'data'])->name('reports.data');
        Route::get('/reports/export', [TreasurerReportController::class, 'export'])->name('reports.export');
    });

Route::middleware(['auth', 'role:SECRETARY'])
    ->prefix('secretary')
    ->name('secretary.')
    ->group(function () {
        Route::get('/dashboard', [SecretaryDashboardController::class, 'index'])->name('dashboard');

        Route::get('/structure', [SecretaryStructureController::class, 'index'])->name('structure.index');
        Route::post('/structure/positions', [SecretaryStructureController::class, 'store'])->name('structure.store');
        Route::put('/structure/positions/{position}', [SecretaryStructureController::class, 'update'])->name('structure.update');
        Route::delete('/structure/positions/{position}', [SecretaryStructureController::class, 'destroy'])->name('structure.destroy');
        Route::put('/structure/members/{student}', [SecretaryStructureController::class, 'updateMember'])->name('structure.members.update');

        Route::get('/schedules', [SecretaryScheduleController::class, 'index'])->name('schedules.index');
        Route::post('/schedules', [SecretaryScheduleController::class, 'store'])->name('schedules.store');
        Route::post('/schedules/randomize', [SecretaryScheduleController::class, 'randomize'])->name('schedules.randomize');
        Route::post('/schedules/randomize/save', [SecretaryScheduleController::class, 'randomizeStore'])->name('schedules.randomize.save');
        Route::put('/schedules/{schedule}', [SecretaryScheduleController::class, 'update'])->name('schedules.update');
        Route::delete('/schedules/{schedule}', [SecretaryScheduleController::class, 'destroy'])->name('schedules.destroy');

        Route::get('/picket-reports', [PicketHistoryController::class, 'index'])->name('picket-reports.index');
    });

Route::middleware(['auth', 'role:DUTA_KEBERSIHAN'])
    ->prefix('duta-kebersihan')
    ->name('duta.')
    ->group(function () {
        Route::get('/dashboard', [DutaDashboardController::class, 'index'])->name('dashboard');

        Route::get('/reports', [PicketReportController::class, 'index'])->name('reports.index');
        Route::post('/reports', [PicketReportController::class, 'store'])->name('reports.store');
    });

Route::middleware(['auth', 'role:STUDENT'])
    ->prefix('student')
    ->name('student.')
    ->group(function () {
        Route::get('/dashboard', [StudentDashboardController::class, 'index'])->name('dashboard');
    });

Route::middleware(['auth', 'role:STUDENT,TREASURER,SECRETARY,DUTA_KEBERSIHAN'])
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
