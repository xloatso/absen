<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\DailyLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DailyLogController extends Controller
{
    private const TZ = 'Asia/Jakarta';

    public function index(Request $request)
    {
        $now = Carbon::now(self::TZ);
        $today = $now->toDateString();

        $logs = DailyLog::with('reviewer')->where('user_id', $request->user()->id)
            ->orderByDesc('tanggal')
            ->paginate(15);

        $todayLog = DailyLog::where('user_id', $request->user()->id)
            ->whereDate('tanggal', $today)
            ->first();

        return view('peserta.daily-logs', compact('logs', 'todayLog', 'today'));
    }

    public function store(Request $request)
    {
        return DB::transaction(function () use ($request) {
            $validated = $request->validate([
                'tanggal' => ['required', 'date_format:Y-m-d'],
                'kegiatan' => ['required', 'string', 'min:10', 'max:5000'],
                'kendala' => ['nullable', 'string', 'max:2000'],
            ]);

            $user = User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            $now = Carbon::now(self::TZ);
            $today = $now->toDateString();

            if ($validated['tanggal'] !== $today) {
                return back()
                    ->withInput()
                    ->with('error', 'Batas pengisian laporan harian untuk tanggal '.$validated['tanggal'].' sudah ditutup pada pukul 00:00 WIB.');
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

            ($existing ?? new DailyLog(['user_id' => $user->id, 'tanggal' => $today]))->fill([
                'attendance_id' => $attendanceId,
                'kegiatan' => $validated['kegiatan'],
                'kendala' => $validated['kendala'] ?? null,
                'status_validasi' => 'submitted',
                'submitted_at' => $now,
                'catatan_mentor' => null,
                'reviewed_by' => null,
                'reviewed_at' => null,
            ])->save();

            return back()->with('success', 'Laporan harian berhasil disimpan.');
        });
    }
}
