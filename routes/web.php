<?php

use App\Http\Controllers\Mentor\MonitoringController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\DailyLogController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route(
            auth()->user()->role === 'mentor' ? 'mentor.monitoring' : 'peserta.attendance'
        );
    }

    return redirect()->route('login');
});

Route::middleware(['auth'])->group(function () {
    Route::prefix('peserta')->middleware('role:peserta')->group(function () {
        Route::get('/absensi', [AttendanceController::class, 'index'])->name('peserta.attendance');
        Route::post('/absensi/clock-in', [AttendanceController::class, 'clockIn'])->name('peserta.clock-in');
        Route::post('/absensi/clock-out', [AttendanceController::class, 'clockOut'])->name('peserta.clock-out');
        Route::post('/absensi/izin', [AttendanceController::class, 'storeLeave'])->name('peserta.leave');

        Route::get('/laporan-harian', [DailyLogController::class, 'index'])->name('peserta.daily-logs');
        Route::post('/laporan-harian', [DailyLogController::class, 'store'])->name('peserta.daily-logs.store');
    });

    Route::prefix('mentor')->middleware('role:mentor')->group(function () {
        Route::get('/monitoring', [MonitoringController::class, 'index'])->name('mentor.monitoring');
        Route::post('/peserta', [MonitoringController::class, 'storePeserta'])->name('mentor.peserta.store');
        Route::delete('/peserta/{user}', [MonitoringController::class, 'destroyPeserta'])->name('mentor.peserta.destroy');
        Route::patch('/absensi/{attendance}/verifikasi', [MonitoringController::class, 'verifyAttendance'])->name('mentor.attendance.verify');
        Route::patch('/laporan-harian/{dailyLog}/validasi', [MonitoringController::class, 'validateDailyLog'])->name('mentor.daily-logs.validate');
        Route::get('/export-csv', [MonitoringController::class, 'exportCsv'])->name('mentor.export-csv');
        Route::get('/export-pdf', [MonitoringController::class, 'exportPdf'])->name('mentor.export-pdf');
        Route::get('/export-excel', [MonitoringController::class, 'exportExcel'])->name('mentor.export-excel');
    });
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [\App\Http\Controllers\Auth\LoginController::class, 'create'])->name('login');
    Route::post('/login', [\App\Http\Controllers\Auth\LoginController::class, 'store']);
});
Route::post('/logout', [\App\Http\Controllers\Auth\LoginController::class, 'destroy'])->middleware('auth')->name('logout');
