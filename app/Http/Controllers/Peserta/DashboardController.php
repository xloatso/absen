<?php

namespace App\Http\Controllers\Peserta;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\DailyLog;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $today = Carbon::now('Asia/Jakarta')->toDateString();

        $counts = Attendance::where('user_id', $user->id)
            ->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');

        $summary = [
            'tepat_waktu' => (int) ($counts['tepat_waktu'] ?? 0),
            'terlambat' => (int) ($counts['terlambat'] ?? 0),
            'izin_sakit' => (int) ($counts['izin'] ?? 0) + (int) ($counts['sakit'] ?? 0),
            'laporan_terisi' => DailyLog::where('user_id', $user->id)->count(),
        ];

        return view('peserta.dashboard', [
            'todayAttendance' => Attendance::where('user_id', $user->id)->whereDate('tanggal', $today)->first(),
            'todayLog' => DailyLog::where('user_id', $user->id)->whereDate('tanggal', $today)->first(),
            'summary' => $summary,
            'feedback' => DailyLog::with('reviewer')
                ->where('user_id', $user->id)
                ->whereNotNull('catatan_mentor')
                ->orderByDesc('tanggal')
                ->limit(5)
                ->get(),
        ]);
    }
}
