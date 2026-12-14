<?php

namespace App\Http\Controllers\Peserta;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\DailyLog;
use App\Models\LearningMaterial;
use App\Models\Task;
use App\Services\ProgressReport;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request, ProgressReport $report)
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

        $taskCounts = Task::where('user_id', $user->id)->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');
        $materials = LearningMaterial::visibleTo($user);

        return view('peserta.dashboard', [
            'todayAttendance' => Attendance::where('user_id', $user->id)->whereDate('tanggal', $today)->first(),
            'todayLog' => DailyLog::where('user_id', $user->id)->whereDate('tanggal', $today)->first(),
            'summary' => $summary,
            'progress' => $report->summaries(collect([$user]))->first(),
            'taskCounts' => $taskCounts,
            'upcomingTasks' => Task::where('user_id', $user->id)->whereIn('status', Task::OPEN_STATUSES)->orderByRaw('tenggat IS NULL')->orderBy('tenggat')->orderBy('id')->limit(3)->get(),
            'materialTotal' => (clone $materials)->count(),
            'latestMaterials' => (clone $materials)->orderByDesc('id')->limit(3)->get(['id', 'judul', 'kategori']),
            'feedback' => DailyLog::with('reviewer')
                ->where('user_id', $user->id)
                ->whereNotNull('catatan_mentor')
                ->orderByDesc('tanggal')
                ->limit(5)
                ->get(),
        ]);
    }
}
