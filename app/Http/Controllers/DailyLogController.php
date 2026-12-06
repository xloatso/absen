<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\DailyLog;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DailyLogController extends Controller
{
    private const TZ = 'Asia/Jakarta';

    public function index(Request $request)
    {
        $now = Carbon::now(self::TZ);
        $today = $now->toDateString();

        $logs = DailyLog::where('user_id', $request->user()->id)
            ->orderByDesc('tanggal')
            ->paginate(15);

        $todayLog = DailyLog::where('user_id', $request->user()->id)
            ->whereDate('tanggal', $today)
            ->first();

        return view('peserta.daily-logs', compact('logs', 'todayLog', 'today'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'tanggal' => ['required', 'date'],
            'kegiatan' => ['required', 'string', 'min:10', 'max:5000'],
            'kendala' => ['nullable', 'string', 'max:2000'],
        ]);

        $user = $request->user();
        $now = Carbon::now(self::TZ);
        $today = $now->toDateString();

        if ($validated['tanggal'] !== $today) {
            return back()
                ->withInput()
                ->with('error', 'Batas pengisian laporan harian untuk tanggal ' . $validated['tanggal'] . ' sudah ditutup pada pukul 00:00 WIB.');
        }

        $existing = DailyLog::where('user_id', $user->id)
            ->whereDate('tanggal', $today)
            ->first();

        if ($existing && $existing->status_validasi === 'approved') {
            return back()->with('error', 'Laporan harian ini sudah disetujui mentor.');
        }

        $attendanceId = Attendance::where('user_id', $user->id)
            ->whereDate('tanggal', $today)
            ->value('id');

        DailyLog::updateOrCreate(
            ['user_id' => $user->id, 'tanggal' => $today],
            [
                'attendance_id' => $attendanceId,
                'kegiatan' => $validated['kegiatan'],
                'kendala' => $validated['kendala'] ?? null,
                'status_validasi' => 'submitted',
                'submitted_at' => $now,
            ]
        );

        return back()->with('success', 'Laporan harian berhasil disimpan.');
    }
}