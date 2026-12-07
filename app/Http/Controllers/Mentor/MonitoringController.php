<?php

namespace App\Http\Controllers\Mentor;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\DailyLog;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Spatie\SimpleExcel\SimpleExcelWriter;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MonitoringController extends Controller
{
    private function buildRekap($pesertaList): array
    {
        return [
            'total_peserta' => $pesertaList->count(),
            'hadir' => $pesertaList->filter(fn ($u) => in_array(optional($u->attendances->first())->status, ['tepat_waktu', 'hadir'], true))->count(),
            'terlambat' => $pesertaList->filter(fn ($u) => optional($u->attendances->first())->status === 'terlambat')->count(),
            'sudah_clock_out' => $pesertaList->filter(fn ($u) => (bool) optional($u->attendances->first())->clock_out)->count(),
            'izin_sakit' => $pesertaList->filter(fn ($u) => in_array(optional($u->attendances->first())->status, ['izin', 'sakit'], true))->count(),
            'belum_absen' => $pesertaList->filter(fn ($u) => $u->attendances->isEmpty())->count(),
            'laporan_terisi' => $pesertaList->filter(fn ($u) => $u->dailyLogs->isNotEmpty())->count(),
        ];
    }

    private function fetchPesertaByDate(User $mentor, string $tanggal)
    {
        return User::where('role', 'peserta')
            ->where('mentor_id', $mentor->id)
            ->with([
                'attendances' => fn ($q) => $q->whereDate('tanggal', $tanggal),
                'dailyLogs' => fn ($q) => $q->whereDate('tanggal', $tanggal),
            ])
            ->orderBy('name')
            ->get();
    }

    public function index(Request $request)
    {
        $mentor = $request->user();
        $tanggal = $request->input('tanggal', Carbon::now('Asia/Jakarta')->toDateString());

        $pesertaList = $this->fetchPesertaByDate($mentor, $tanggal);
        $rekap = $this->buildRekap($pesertaList);

        return view('mentor.monitoring', compact('pesertaList', 'rekap', 'tanggal'));
    }

    public function storePeserta(Request $request)
    {
        if ($request->filled('phone') && str_starts_with($request->phone, '0')) {
            $request->merge([
                'phone' => '62' . substr($request->phone, 1),
            ]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'phone' => ['required', 'string', 'regex:/^628[0-9]{7,13}$/'],
            'jam_masuk_standar' => ['nullable', 'date_format:H:i'],
            'jam_pulang_standar' => ['nullable', 'date_format:H:i'],
            'toleransi_menit' => ['nullable', 'integer', 'min:0', 'max:120'],
        ], [
            'phone.regex' => 'Nomor WhatsApp harus diawali 08 atau 628 dan hanya berisi angka.',
            'email.unique' => 'Email ini sudah terdaftar.',
        ]);

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => 'peserta',
            'phone' => $validated['phone'],
            'jam_masuk_standar' => isset($validated['jam_masuk_standar']) ? $validated['jam_masuk_standar'] . ':00' : '08:00:00',
            'jam_pulang_standar' => isset($validated['jam_pulang_standar']) ? $validated['jam_pulang_standar'] . ':00' : '17:00:00',
            'toleransi_menit' => $validated['toleransi_menit'] ?? 15,
            'mentor_id' => $request->user()->id,
        ]);

        return back()->with('success', 'Akun peserta PKL berhasil didaftarkan.');
    }

    public function destroyPeserta(Request $request, User $user)
    {
        if ($user->role !== 'peserta' || $user->mentor_id !== $request->user()->id) {
            abort(403, 'Anda tidak berhak menghapus akun peserta ini.');
        }

        $user->delete();

        return back()->with('success', 'Akun peserta berhasil dihapus.');
    }

    public function verifyAttendance(Request $request, Attendance $attendance)
    {
        $validated = $request->validate([
            'status_verifikasi' => ['required', 'in:disetujui,ditolak,approved,rejected'],
            'catatan_mentor' => ['nullable', 'string', 'max:500'],
        ]);

        $attendance->loadMissing('user');
        if ($attendance->user->mentor_id !== $request->user()->id) {
            abort(403);
        }

        $mappedStatus = in_array($validated['status_verifikasi'], ['disetujui', 'approved'], true)
            ? 'approved'
            : 'rejected';

        $attendance->update([
            'status_izin' => $mappedStatus,
            'catatan_mentor' => $validated['catatan_mentor'] ?? null,
            'approved_by' => $request->user()->id,
            'approved_at' => Carbon::now('Asia/Jakarta'),
        ]);

        return back()->with('success', 'Status kehadiran/izin berhasil diperbarui.');
    }

    public function validateDailyLog(Request $request, DailyLog $dailyLog)
    {
        $validated = $request->validate([
            'status_validasi' => ['required', 'in:disetujui,revisi,approved,revision'],
            'catatan_mentor' => ['nullable', 'string', 'max:500'],
        ]);

        $dailyLog->loadMissing('user');
        if ($dailyLog->user->mentor_id !== $request->user()->id) {
            abort(403);
        }

        $mappedStatus = in_array($validated['status_validasi'], ['disetujui', 'approved'], true)
            ? 'approved'
            : 'revision';

        $dailyLog->update([
            'status_validasi' => $mappedStatus,
            'catatan_mentor' => $validated['catatan_mentor'] ?? null,
        ]);

        return back()->with('success', 'Laporan harian berhasil divalidasi.');
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $mentor = $request->user();
        $tanggal = $request->input('tanggal', Carbon::now('Asia/Jakarta')->toDateString());
        $fileName = "rekap-absensi-{$tanggal}.csv";

        $pesertaList = $this->fetchPesertaByDate($mentor, $tanggal);

        return response()->streamDownload(function () use ($pesertaList, $tanggal) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'Tanggal',
                'Nama Peserta',
                'Email',
                'No HP',
                'Clock-In',
                'Clock-Out',
                'Status Kehadiran',
                'Terlambat (Menit)',
                'Durasi Kerja (Menit)',
                'Status Izin',
                'Status Laporan',
            ]);

            foreach ($pesertaList as $peserta) {
                $att = $peserta->attendances->first();
                $log = $peserta->dailyLogs->first();

                fputcsv($handle, [
                    $tanggal,
                    $peserta->name,
                    $peserta->email,
                    $peserta->phone ?? '-',
                    optional($att)->clock_in ?? '-',
                    optional($att)->clock_out ?? '-',
                    optional($att)->status ?? 'belum_absen',
                    optional($att)->menit_terlambat ?? 0,
                    optional($att)->durasi_kerja_menit ?? 0,
                    optional($att)->status_izin ?? '-',
                    optional($log)->status_validasi ?? 'belum_terisi',
                ]);
            }

            fclose($handle);
        }, $fileName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportPdf(Request $request)
    {
        $mentor = $request->user();
        $tanggal = $request->input('tanggal', Carbon::now('Asia/Jakarta')->toDateString());

        $pesertaList = $this->fetchPesertaByDate($mentor, $tanggal);
        $rekap = $this->buildRekap($pesertaList);

        $pdf = Pdf::loadView('mentor.exports.monitoring-pdf', compact('pesertaList', 'rekap', 'tanggal', 'mentor'))
            ->setPaper('a4', 'landscape');

        return $pdf->download("rekap-absensi-{$tanggal}.pdf");
    }

    public function exportExcel(Request $request)
    {
        $mentor = $request->user();
        $tanggal = $request->input('tanggal', Carbon::now('Asia/Jakarta')->toDateString());
        $pesertaList = $this->fetchPesertaByDate($mentor, $tanggal);

        $fileName = "rekap-absensi-{$tanggal}.xlsx";
        $tempPath = sys_get_temp_dir() . '/' . uniqid('rekap_', true) . '.xlsx';

        $writer = SimpleExcelWriter::create($tempPath);

        foreach ($pesertaList as $index => $peserta) {
            $att = $peserta->attendances->first();
            $log = $peserta->dailyLogs->first();

            $writer->addRow([
                'No' => $index + 1,
                'Tanggal' => $tanggal,
                'Nama Peserta' => $peserta->name,
                'Email' => $peserta->email,
                'No WhatsApp' => $peserta->phone ?? '-',
                'Clock-In' => optional($att)->clock_in ?? '-',
                'Clock-Out' => optional($att)->clock_out ?? '-',
                'Status Kehadiran' => optional($att)->status ?? 'belum_absen',
                'Terlambat (Menit)' => optional($att)->menit_terlambat ?? 0,
                'Durasi Kerja (Menit)' => optional($att)->durasi_kerja_menit ?? 0,
                'Status Izin' => optional($att)->status_izin ?? '-',
                'Keterangan Izin' => optional($att)->keterangan_izin ?? '-',
                'Status Laporan' => optional($log)->status_validasi ?? 'belum_terisi',
                'Ringkasan Kegiatan' => optional($log)->kegiatan ?? '-',
            ]);
        }

        $writer->close();

        return response()->download($tempPath, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }
}
