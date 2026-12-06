<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\DailyLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MentorController extends Controller
{
    private const TZ = 'Asia/Jakarta';

    public function monitoring(Request $request)
    {
        $mentor = $request->user();
        $tanggal = $request->input('tanggal', Carbon::now(self::TZ)->toDateString());

        $pesertaQuery = User::where('role', 'peserta');
        if ($mentor->isMentor()) {
            $pesertaQuery->where('mentor_id', $mentor->id);
        }

        $pesertaList = $pesertaQuery->with([
            'attendances' => fn($q) => $q->whereDate('tanggal', $tanggal),
            'dailyLogs' => fn($q) => $q->whereDate('tanggal', $tanggal),
        ])->orderBy('name')->get();

        $rekap = [
            'total_peserta' => $pesertaList->count(),
            'hadir' => $pesertaList->filter(fn($p) => in_array($p->attendances->first()?->status, ['tepat_waktu', 'terlambat']))->count(),
            'terlambat' => $pesertaList->filter(fn($p) => $p->attendances->first()?->status === 'terlambat')->count(),
            'belum_absen' => $pesertaList->filter(fn($p) => !$p->attendances->first())->count(),
            'izin_sakit' => $pesertaList->filter(fn($p) => in_array($p->attendances->first()?->status, ['izin', 'sakit']))->count(),
            'laporan_terisi' => $pesertaList->filter(fn($p) => (bool) $p->dailyLogs->first())->count(),
        ];

        return view('mentor.monitoring', compact('pesertaList', 'rekap', 'tanggal'));
    }

    public function updateSchedule(Request $request, User $peserta)
    {
        $validated = $request->validate([
            'jam_masuk_standar' => ['required', 'date_format:H:i'],
            'jam_pulang_standar' => ['required', 'date_format:H:i'],
            'toleransi_menit' => ['required', 'integer', 'min:0', 'max:120'],
        ]);

        $peserta->update([
            'jam_masuk_standar' => $validated['jam_masuk_standar'] . ':00',
            'jam_pulang_standar' => $validated['jam_pulang_standar'] . ':00',
            'toleransi_menit' => $validated['toleransi_menit'],
        ]);

        return back()->with('success', 'Pengaturan jam kerja ' . $peserta->name . ' berhasil diperbarui.');
    }

    public function verifyLeave(Request $request, Attendance $attendance)
    {
        $validated = $request->validate([
            'keputusan' => ['required', 'in:approved,rejected'],
            'catatan_mentor' => ['nullable', 'string', 'max:1000'],
        ]);

        $attendance->update([
            'status_izin' => $validated['keputusan'],
            'catatan_mentor' => $validated['catatan_mentor'] ?? null,
            'approved_by' => $request->user()->id,
            'approved_at' => Carbon::now(self::TZ),
        ]);

        return back()->with('success', 'Pengajuan izin/sakit telah diperbarui menjadi ' . strtoupper($validated['keputusan']) . '.');
    }

    public function verifyDailyLog(Request $request, DailyLog $dailyLog)
    {
        $validated = $request->validate([
            'status_validasi' => ['required', 'in:approved,revision'],
            'catatan_mentor' => ['nullable', 'string', 'max:1000'],
        ]);

        $dailyLog->update([
            'status_validasi' => $validated['status_validasi'],
            'catatan_mentor' => $validated['catatan_mentor'] ?? null,
        ]);

        return back()->with('success', 'Validasi laporan harian berhasil disimpan.');
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $dari = $request->input('dari', Carbon::now(self::TZ)->startOfMonth()->toDateString());
        $sampai = $request->input('sampai', Carbon::now(self::TZ)->toDateString());

        $attendances = Attendance::with(['user', 'dailyLog'])
            ->whereBetween('tanggal', [$dari, $sampai])
            ->orderBy('tanggal')
            ->get();

        $fileName = "rekap-absensi-pkl-{$dari}-sd-{$sampai}.csv";

        return response()->streamDownload(function () use ($attendances) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'Tanggal',
                'Nama Peserta',
                'Clock In',
                'Clock Out',
                'Status Kehadiran',
                'Terlambat (Menit)',
                'Durasi Kerja (Menit)',
                'Status Laporan Harian',
                'Ringkasan Kegiatan',
            ]);

            foreach ($attendances as $row) {
                fputcsv($handle, [
                    $row->tanggal->toDateString(),
                    $row->user->name,
                    $row->clock_in ?? '-',
                    $row->clock_out ?? '-',
                    $row->status,
                    $row->menit_terlambat,
                    $row->durasi_kerja_menit ?? 0,
                    $row->dailyLog ? $row->dailyLog->status_validasi : 'belum_terisi',
                    $row->dailyLog?->kegiatan ?? '-',
                ]);
            }

            fclose($handle);
        }, $fileName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}