<?php

use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DailyLogController;
use App\Http\Controllers\Mentor\DashboardController as MentorDashboardController;
use App\Http\Controllers\Mentor\MonitoringController;
use App\Http\Controllers\NotificationSettingsController;
use App\Http\Controllers\Peserta\DashboardController as PesertaDashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SchedulerController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route(
            auth()->user()->role === 'mentor' ? 'mentor.dashboard' : 'peserta.dashboard'
        );
    }

    return redirect()->route('login');
});

Route::middleware(['auth', 'password.fresh'])->group(function () {
    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profil', [ProfileController::class, 'update'])->middleware('throttle:10,1')->name('profile.update');
    Route::put('/profil/password', [ProfileController::class, 'password'])->middleware('throttle:5,1')->name('profile.password');
    Route::prefix('peserta')->middleware('role:peserta')->group(function () {
        Route::get('/dashboard', [PesertaDashboardController::class, 'index'])->name('peserta.dashboard');
        Route::get('/absensi', [AttendanceController::class, 'index'])->name('peserta.attendance');
        Route::post('/absensi/clock-in', [AttendanceController::class, 'clockIn'])->name('peserta.clock-in');
        Route::post('/absensi/clock-out', [AttendanceController::class, 'clockOut'])->name('peserta.clock-out');
        Route::post('/absensi/izin', [AttendanceController::class, 'storeLeave'])->name('peserta.leave');

        Route::get('/absensi/{attendance}/bukti', [AttendanceController::class, 'evidence'])->name('peserta.evidence');
        Route::get('/absensi/{attendance}/foto/{jenis}', [AttendanceController::class, 'photo'])->whereIn('jenis', ['masuk', 'pulang'])->name('peserta.photo');
        Route::get('/laporan-harian', [DailyLogController::class, 'index'])->name('peserta.daily-logs');
        Route::post('/laporan-harian', [DailyLogController::class, 'store'])->name('peserta.daily-logs.store');
    });

    Route::prefix('mentor')->middleware('role:mentor')->group(function () {
        Route::get('/dashboard', [MentorDashboardController::class, 'index'])->name('mentor.dashboard');
        Route::get('/monitoring', [MonitoringController::class, 'index'])->name('mentor.monitoring');
        Route::post('/peserta', [MonitoringController::class, 'storePeserta'])->name('mentor.peserta.store');
        Route::get('/peserta/{user}', [MonitoringController::class, 'showPeserta'])->name('mentor.peserta.show');
        Route::patch('/peserta/{user}', [MonitoringController::class, 'updatePeserta'])->name('mentor.peserta.update');
        Route::delete('/peserta/{user}', [MonitoringController::class, 'destroyPeserta'])->name('mentor.peserta.destroy');
        Route::patch('/peserta/{user}/password', [MonitoringController::class, 'resetPassword'])->middleware('throttle:10,1')->name('mentor.peserta.password');
        Route::delete('/absensi/{attendance}', [MonitoringController::class, 'resetAttendance'])->middleware('throttle:10,1')->name('mentor.attendance.reset');
        Route::patch('/absensi/{attendance}/verifikasi', [MonitoringController::class, 'verifyAttendance'])->name('mentor.attendance.verify');
        Route::patch('/laporan-harian/{dailyLog}/validasi', [MonitoringController::class, 'validateDailyLog'])->name('mentor.daily-logs.validate');
        Route::get('/notifikasi', [NotificationSettingsController::class, 'index'])->name('mentor.notifications');
        Route::post('/notifikasi/connection', [NotificationSettingsController::class, 'connection'])->middleware('throttle:3,1')->name('mentor.notifications.connection');
        Route::post('/notifikasi/test', [NotificationSettingsController::class, 'test'])->middleware('throttle:1,1')->name('mentor.notifications.test');
        Route::get('/absensi/{attendance}/bukti', [AttendanceController::class, 'evidence'])->name('mentor.evidence');
        Route::get('/absensi/{attendance}/foto/{jenis}', [AttendanceController::class, 'photo'])->whereIn('jenis', ['masuk', 'pulang'])->name('mentor.photo');
        Route::get('/export-csv', [MonitoringController::class, 'exportCsv'])->name('mentor.export-csv');
        Route::get('/export-pdf', [MonitoringController::class, 'exportPdf'])->name('mentor.export-pdf');
        Route::get('/export-excel', [MonitoringController::class, 'exportExcel'])->name('mentor.export-excel');
    });
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:login');
});
Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

Route::post('/internal/tasks', SchedulerController::class)->middleware('throttle:6,1');
