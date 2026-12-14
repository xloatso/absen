<?php

namespace App\Http\Controllers\Mentor;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\DailyLog;
use App\Models\LearningMaterial;
use App\Models\Task;
use App\Models\User;
use App\Services\ProgressReport;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request, ProgressReport $report)
    {
        $mentor = $request->user();
        $today = Carbon::now('Asia/Jakarta')->toDateString();

        $ids = User::where('role', 'peserta')->where('mentor_id', $mentor->id)->select('users.id');
        $counts = Attendance::whereIn('user_id', clone $ids)->whereDate('tanggal', $today)
            ->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');
        $total = (clone $ids)->count();
        $recorded = (int) $counts->sum();

        $rekap = [
            'total_peserta' => $total,
            'hadir' => (int) ($counts['tepat_waktu'] ?? 0) + (int) ($counts['hadir'] ?? 0),
            'terlambat' => (int) ($counts['terlambat'] ?? 0),
            'izin_sakit' => (int) ($counts['izin'] ?? 0) + (int) ($counts['sakit'] ?? 0),
            'belum_absen' => $total - $recorded,
        ];

        $pendingLeaves = Attendance::with('user:id,name')
            ->whereIn('user_id', clone $ids)
            ->whereIn('status', ['izin', 'sakit'])
            ->where('status_izin', 'pending')
            ->orderBy('tanggal')->limit(10)->get();

        $pendingLogs = DailyLog::with('user:id,name')
            ->whereIn('user_id', clone $ids)
            ->where('status_validasi', 'submitted')
            ->orderBy('tanggal')->limit(10)->get();

        $notYet = User::where('role', 'peserta')->where('mentor_id', $mentor->id)
            ->whereDoesntHave('attendances', fn ($q) => $q->whereDate('tanggal', $today))
            ->orderBy('name')->limit(10)->get(['id', 'name']);

        $tasksForMentor = Task::forMentor($mentor);
        $materials = LearningMaterial::where('created_by', $mentor->id);

        return view('mentor.dashboard', [
            'progressCohort' => $report->cohort($report->summaries(User::where('role', 'peserta')->where('mentor_id', $mentor->id)->get(['id', 'created_at']))),
            'tanggal' => $today,
            'pendingTasks' => (clone $tasksForMentor)->with('user:id,name')->where('status', 'submitted')->orderBy('submitted_at')->limit(5)->get(),
            'pendingTasksTotal' => (clone $tasksForMentor)->where('status', 'submitted')->count(),
            'openTasksTotal' => (clone $tasksForMentor)->whereIn('status', Task::OPEN_STATUSES)->count(),
            'materialTotal' => (clone $materials)->count(),
            'materialPublished' => (clone $materials)->where('is_published', true)->count(),
            'rekap' => $rekap,
            'pendingLeaves' => $pendingLeaves,
            'pendingLogs' => $pendingLogs,
            'notYet' => $notYet,
            'pendingLeavesTotal' => Attendance::whereIn('user_id', clone $ids)->whereIn('status', ['izin', 'sakit'])->where('status_izin', 'pending')->count(),
            'pendingLogsTotal' => DailyLog::whereIn('user_id', clone $ids)->where('status_validasi', 'submitted')->count(),
        ]);
    }
}
