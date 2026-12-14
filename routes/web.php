<?php

use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DailyLogController;
use App\Http\Controllers\Mentor\DashboardController as MentorDashboardController;
use App\Http\Controllers\Mentor\LearningMaterialController as MentorMaterialController;
use App\Http\Controllers\Mentor\MonitoringController;
use App\Http\Controllers\Mentor\ProgressController as MentorProgressController;
use App\Http\Controllers\Mentor\TaskController as MentorTaskController;
use App\Http\Controllers\NotificationSettingsController;
use App\Http\Controllers\Peserta\DashboardController as PesertaDashboardController;
use App\Http\Controllers\Peserta\LearningMaterialController as PesertaMaterialController;
use App\Http\Controllers\Peserta\ProgressController as PesertaProgressController;
use App\Http\Controllers\Peserta\TaskController as PesertaTaskController;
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

        Route::get('/tugas', [PesertaTaskController::class, 'index'])->name('peserta.tasks.index');
        Route::get('/tugas/{task}', [PesertaTaskController::class, 'show'])->name('peserta.tasks.show');
        Route::patch('/tugas/{task}/mulai', [PesertaTaskController::class, 'start'])->middleware('throttle:30,1')->name('peserta.tasks.start');
        Route::post('/tugas/{task}/kumpul', [PesertaTaskController::class, 'submit'])->middleware('throttle:20,1')->name('peserta.tasks.submit');
        Route::get('/tugas/{task}/lampiran', [PesertaTaskController::class, 'attachment'])->name('peserta.tasks.attachment');

        Route::get('/materi', [PesertaMaterialController::class, 'index'])->name('peserta.materials.index');
        Route::get('/materi/{material}', [PesertaMaterialController::class, 'show'])->name('peserta.materials.show');
        Route::get('/materi/{material}/berkas', [PesertaMaterialController::class, 'file'])->name('peserta.materials.file');

        Route::get('/progres', [PesertaProgressController::class, 'index'])->name('peserta.progress');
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

        Route::get('/tugas', [MentorTaskController::class, 'index'])->name('mentor.tasks.index');
        Route::get('/tugas/buat', [MentorTaskController::class, 'create'])->name('mentor.tasks.create');
        Route::post('/tugas', [MentorTaskController::class, 'store'])->middleware('throttle:30,1')->name('mentor.tasks.store');
        Route::get('/tugas/{task}', [MentorTaskController::class, 'show'])->name('mentor.tasks.show');
        Route::get('/tugas/{task}/ubah', [MentorTaskController::class, 'edit'])->name('mentor.tasks.edit');
        Route::patch('/tugas/{task}', [MentorTaskController::class, 'update'])->name('mentor.tasks.update');
        Route::delete('/tugas/{task}', [MentorTaskController::class, 'destroy'])->name('mentor.tasks.destroy');
        Route::patch('/tugas/{task}/penilaian', [MentorTaskController::class, 'review'])->name('mentor.tasks.review');
        Route::get('/tugas/{task}/lampiran', [MentorTaskController::class, 'attachment'])->name('mentor.tasks.attachment');

        Route::get('/materi', [MentorMaterialController::class, 'index'])->name('mentor.materials.index');
        Route::get('/materi/buat', [MentorMaterialController::class, 'create'])->name('mentor.materials.create');
        Route::post('/materi', [MentorMaterialController::class, 'store'])->middleware('throttle:30,1')->name('mentor.materials.store');
        Route::get('/materi/{material}/ubah', [MentorMaterialController::class, 'edit'])->name('mentor.materials.edit');
        Route::patch('/materi/{material}', [MentorMaterialController::class, 'update'])->name('mentor.materials.update');
        Route::patch('/materi/{material}/terbit', [MentorMaterialController::class, 'publish'])->name('mentor.materials.publish');
        Route::delete('/materi/{material}', [MentorMaterialController::class, 'destroy'])->name('mentor.materials.destroy');
        Route::get('/materi/{material}/berkas', [MentorMaterialController::class, 'file'])->name('mentor.materials.file');

        Route::get('/progres', [MentorProgressController::class, 'index'])->name('mentor.progress');
        Route::get('/progres/{user}', [MentorProgressController::class, 'show'])->name('mentor.progress.show');
    });
});

// Public information pages: reachable without logging in (linked from /login).
Route::view('/panduan', 'public.guide')->name('guide');
Route::view('/privasi', 'public.privacy')->name('privacy');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:login');
});
Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

Route::post('/internal/tasks', SchedulerController::class)->middleware('throttle:6,1');
