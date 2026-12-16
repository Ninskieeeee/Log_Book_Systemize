<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\FilterController;
use App\Http\Controllers\LogbookController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\WorkdayChangeRequestController;
use App\Http\Controllers\WorkPeriodController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route(auth()->check() ? 'dashboard' : 'login');
});

Route::permanentRedirect('/login', '/logbook/login');
Route::permanentRedirect('/register', '/logbook/signup');
Route::permanentRedirect('/logbook', '/logbook/records');

Route::prefix('logbook')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->middleware('auth')->name('dashboard');

    Route::middleware(['auth', 'admin'])->group(function () {
        Route::get('/admin/work-period', [WorkPeriodController::class, 'edit'])->name('period.edit');
        Route::put('/admin/work-period', [WorkPeriodController::class, 'update'])->name('period.update');
        Route::put('/admin/users/{person}/work-period', [WorkPeriodController::class, 'update'])->name('period.user');
        Route::get('/admin/workday-change-requests', [WorkdayChangeRequestController::class, 'adminIndex'])->name('workday-requests.admin');
        Route::post('/admin/workday-change-requests/{workdayChangeRequest}/approve', [WorkdayChangeRequestController::class, 'approve'])->name('workday-requests.approve');
        Route::post('/admin/workday-change-requests/{workdayChangeRequest}/reject', [WorkdayChangeRequestController::class, 'reject'])->name('workday-requests.reject');
        Route::post('/admin/calendar-adjustments/filter', [FilterController::class, 'calendar'])->name('calendar.index.filter');
        Route::get('/admin/calendar-adjustments', [CalendarController::class, 'index'])->name('calendar.index');
        Route::post('/admin/calendar-adjustments', [CalendarController::class, 'change'])->name('calendar.store');
        Route::put('/admin/calendar-adjustments/weekdays', [CalendarController::class, 'change'])->name('calendar.weekdays');
        Route::patch('/admin/calendar-adjustments/{adjustment}', [CalendarController::class, 'change'])->name('calendar.update');
        Route::delete('/admin/calendar-adjustments/{adjustment}', [CalendarController::class, 'change'])->name('calendar.destroy');
        Route::post('/admin/users/filter', [FilterController::class, 'users'])->name('admin.users.filter');
        Route::get('/admin/users', [AdminController::class, 'users'])->name('admin.users');
        Route::patch('/admin/users/{person}', [AdminController::class, 'update'])->name('admin.users.update');
        Route::get('/admin/audit-log', [AdminController::class, 'audit'])->name('admin.audit');
        Route::get('/admin', [DashboardController::class, 'index'])->name('admin.dashboard');
        Route::get('/admin/users/{person}/summary', [DashboardController::class, 'show'])->name('admin.summary');
    });

    Route::middleware('auth')->group(function () {
        Route::get('/workday-change-requests', [WorkdayChangeRequestController::class, 'index'])->name('workday-requests.index');
        Route::post('/workday-change-requests', [WorkdayChangeRequestController::class, 'store'])->name('workday-requests.store');
        Route::get('/my-hours', [DashboardController::class, 'hours'])->name('hours');
        Route::post('/records/export', ExportController::class)->name('logbook.export');
        Route::post('/records/filter', [FilterController::class, 'records'])->name('logbook.filter');
        Route::get('/records', [LogbookController::class, 'index'])->name('logbook');
        Route::match(['put', 'delete'], '/records/{owner}/{day}', [LogbookController::class, 'write'])->name('attendance.write');

        Route::get('/account-settings', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::patch('/account-settings', [ProfileController::class, 'update'])->name('profile.update');
        Route::delete('/account-settings', [ProfileController::class, 'destroy'])->name('profile.destroy');
    });

    require __DIR__.'/auth.php';
});
