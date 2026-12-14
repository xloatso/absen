<?php

namespace App\Http\Controllers\Mentor;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\DailyLog;
use App\Models\User;
use App\Services\EvidenceStorage;
use App\Services\NotificationService;
use App\Support\PhoneNumber;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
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
            ->when(request()->filled('q'), function ($q) {
                $term = '%'.str_replace(['%', '_'], ['\%', '\_'], request('q')).'%';
                $q->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('email', 'like', $term));
            })
            ->when(request()->filled('status'), function ($q) use ($tanggal) {
                $status = request('status');
                $condition = fn ($a) => $a->whereDate('tanggal', $tanggal);
                if ($status === 'belum_absen') {
                    $q->whereDoesntHave('attendances', $condition);
                } else {
                    $q->whereHas('attendances', fn ($a) => $a->whereDate('tanggal', $tanggal)->where('status', $status));
                }
            })
            ->orderBy('name');
    }

    public function index(Request $request)
    {
        $mentor = $request->user();
        $request->validate(['tanggal' => ['nullable', 'date_format:Y-m-d'], 'q' => ['nullable', 'string', 'max:100'], 'status' => ['nullable', 'in:tepat_waktu,terlambat,izin,sakit,belum_absen']]);
        $tanggal = $request->input('tanggal') ?: Carbon::now('Asia/Jakarta')->toDateString();

        $ids = $this->fetchPesertaByDate($mentor, $tanggal)->reorder()->select('users.id');
        $attQuery = Attendance::whereIn('user_id', clone $ids)->whereDate('tanggal', $tanggal);
        $counts = (clone $attQuery)->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');
        $total = (clone $ids)->count();
        $rekap = [
            'total_peserta' => $total,
            'hadir' => ($counts['tepat_waktu'] ?? 0) + ($counts['hadir'] ?? 0),
            'terlambat' => $counts['terlambat'] ?? 0,
            'izin_sakit' => ($counts['izin'] ?? 0) + ($counts['sakit'] ?? 0),
            'belum_absen' => $total - (clone $attQuery)->count(),
            'sudah_clock_out' => (clone $attQuery)->whereNotNull('clock_out')->count(),
            'laporan_terisi' => DailyLog::whereIn('user_id', clone $ids)->whereDate('tanggal', $tanggal)->count(),
        ];
        $pesertaList = $this->fetchPesertaByDate($mentor, $tanggal)->paginate(15)->withQueryString();

        return view('mentor.monitoring', compact('pesertaList', 'rekap', 'tanggal'));
    }

    public function showPeserta(Request $request, User $user)
    {
        abort_unless($user->role === 'peserta' && $user->mentor_id === $request->user()->id, 403);
        $request->validate(['tanggal' => ['nullable', 'date_format:Y-m-d']]);
        $tanggal = $request->input('tanggal') ?: now('Asia/Jakarta')->toDateString();

        return view('mentor.participant', [
            'participant' => $user, 'tanggal' => $tanggal,
            'att' => $user->attendances()->whereDate('tanggal', $tanggal)->first(),
            'log' => $user->dailyLogs()->whereDate('tanggal', $tanggal)->first(),
        ]);
    }

    public function storePeserta(Request $request)
    {
        $request->validate(['phone' => ['required', 'string', 'max:30']]);
        $request->merge(['phone' => PhoneNumber::normalize($request->input('phone'))]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:12', 'max:128'],
            'phone' => ['required', 'string', 'regex:/^628[0-9]{7,13}$/'],
            'jam_masuk_standar' => ['nullable', 'date_format:H:i'],
            'jam_pulang_standar' => ['nullable', 'date_format:H:i', 'after:jam_masuk_standar'],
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
            'jam_masuk_standar' => isset($validated['jam_masuk_standar']) ? $validated['jam_masuk_standar'].':00' : '08:00:00',
            'jam_pulang_standar' => isset($validated['jam_pulang_standar']) ? $validated['jam_pulang_standar'].':00' : '17:00:00',
            'toleransi_menit' => $validated['toleransi_menit'] ?? 15,
            'mentor_id' => $request->user()->id,
        ]);

        return back()->with('success', 'Akun peserta PKL berhasil didaftarkan.');
    }

    public function destroyPeserta(Request $request, User $user)
    {
        return DB::transaction(function () use ($request, $user) {
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $user->refresh();
            if ($user->role !== 'peserta' || $user->mentor_id !== $request->user()->id) {
                abort(403, 'Anda tidak berhak menghapus akun peserta ini.');
            }

            $attendances = $user->attendances()->get(['bukti_izin_path', 'foto_clock_in_path', 'foto_clock_out_path']);
            $paths = $attendances->flatMap(fn ($a) => [$a->bukti_izin_path, $a->foto_clock_in_path, $a->foto_clock_out_path])
                ->merge($user->tasks()->whereNotNull('lampiran_path')->pluck('lampiran_path'))
                ->filter()->unique();
            foreach ($paths as $path) {
                app(EvidenceStorage::class)->delete($path);
            }
            $user->delete();

            return redirect()->route('mentor.monitoring')->with('success', 'Akun peserta berhasil dihapus.');
        });
    }

    public function resetAttendance(Request $request, Attendance $attendance)
    {
        return DB::transaction(function () use ($request, $attendance) {
            $participant = User::whereKey($attendance->user_id)->lockForUpdate()->firstOrFail();
            abort_unless($participant->isPeserta() && $participant->mentor_id === $request->user()->id, 403);
            $attendance->refresh();
            $date = $attendance->tanggal->toDateString();
            $request->validate(['tanggal' => ['required', 'date_format:Y-m-d', Rule::in([$date])], 'confirm' => ['accepted']]);
            if (! $attendance->clock_in || ! in_array($attendance->status, ['tepat_waktu', 'terlambat'], true)) {
                return back()->with('error', 'Reset hanya tersedia untuk peserta yang sudah absen masuk.');
            }
            $paths = array_filter([$attendance->bukti_izin_path, $attendance->foto_clock_in_path, $attendance->foto_clock_out_path]);
            $attendance->delete();
            foreach ($paths as $path) {
                DB::afterCommit(function () use ($path, $attendance) {
                    try {
                        app(EvidenceStorage::class)->delete($path);
                    } catch (\Throwable) {
                        logger()->warning('Evidence cleanup failed after reset', ['attendance_id' => $attendance->id]);
                    }
                });
            }

            return redirect()->route('mentor.peserta.show', ['user' => $participant, 'tanggal' => $date])
                ->with('success', 'Absensi tanggal '.$date.' berhasil direset. Laporan harian tetap tersimpan.');
        });
    }

    public function verifyAttendance(Request $request, Attendance $attendance)
    {
        return DB::transaction(function () use ($request, $attendance) {
            User::whereKey($attendance->user_id)->lockForUpdate()->firstOrFail();
            $attendance->refresh();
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

            abort_unless(in_array($attendance->status, ['izin', 'sakit'], true), 422);
            $attendance->update([
                'status_izin' => $mappedStatus,
                'catatan_mentor' => $validated['catatan_mentor'] ?? null,
                'approved_by' => $request->user()->id,
                'approved_at' => Carbon::now('Asia/Jakarta'),
            ]);

            if ($attendance->wasChanged('status_izin')) {
                DB::afterCommit(fn () => app(NotificationService::class)->attendanceEvent($attendance, 'leave_decided'));
            }

            return back()->with('success', 'Status kehadiran/izin berhasil diperbarui.');
        });
    }

    public function validateDailyLog(Request $request, DailyLog $dailyLog)
    {
        return DB::transaction(function () use ($request, $dailyLog) {
            User::whereKey($dailyLog->user_id)->lockForUpdate()->firstOrFail();
            $dailyLog->refresh();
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
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => Carbon::now('Asia/Jakarta'),
            ]);

            return back()->with('success', 'Laporan harian berhasil divalidasi.');
        });
    }

    private static function csvCell(?string $value): string
    {
        $value = $value ?? '';

        return preg_match('/^[=+@\-\t\r\n]/', $value) ? "'".$value : $value;
    }

    public function updatePeserta(Request $request, User $user)
    {
        abort_unless($user->role === 'peserta' && $user->mentor_id === $request->user()->id, 403);
        $request->validate(['phone' => ['required', 'string', 'max:30']]);
        $request->merge(['phone' => PhoneNumber::normalize($request->input('phone'))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user)],
            'phone' => ['required', 'string'],
            'jam_masuk_standar' => ['required', 'date_format:H:i'],
            'jam_pulang_standar' => ['required', 'date_format:H:i', 'after:jam_masuk_standar'],
            'toleransi_menit' => ['required', 'integer', 'min:0', 'max:120'],
        ]);
        $data['jam_masuk_standar'] .= ':00';
        $data['jam_pulang_standar'] .= ':00';
        $user->update($data);

        return back()->with('success', 'Data peserta berhasil diperbarui.');
    }

    public function resetPassword(Request $request, User $user)
    {
        $request->validate(['confirm' => ['accepted']], ['confirm.accepted' => 'Centang konfirmasi untuk mereset kata sandi.']);

        return DB::transaction(function () use ($request, $user) {
            $participant = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            abort_unless($participant->isPeserta() && $participant->mentor_id === $request->user()->id, 403);

            $temporary = Str::password(14, symbols: false, spaces: false);
            $participant->forceFill([
                'password' => $temporary,
                'must_change_password' => true,
                'remember_token' => null,
            ])->save();

            if (config('session.driver') === 'database') {
                DB::table('sessions')->where('user_id', $participant->id)->delete();
            }

            logger()->info('Participant password reset by mentor', ['mentor_id' => $request->user()->id, 'participant_id' => $participant->id]);

            return back()->with('success', 'Kata sandi '.$participant->name.' berhasil direset.')->with('temp_password', $temporary);
        });
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $mentor = $request->user();
        $request->validate(['tanggal' => ['nullable', 'date_format:Y-m-d'], 'q' => ['nullable', 'string', 'max:100'], 'status' => ['nullable', 'in:tepat_waktu,terlambat,izin,sakit,belum_absen']]);
        $tanggal = $request->input('tanggal') ?: Carbon::now('Asia/Jakarta')->toDateString();
        $fileName = "rekap-absensi-{$tanggal}.csv";

        $pesertaList = $this->fetchPesertaByDate($mentor, $tanggal)->get();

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
                    self::csvCell($peserta->name),
                    self::csvCell($peserta->email),
                    self::csvCell($peserta->phone ?? '-'),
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
        $request->validate(['tanggal' => ['nullable', 'date_format:Y-m-d'], 'q' => ['nullable', 'string', 'max:100'], 'status' => ['nullable', 'in:tepat_waktu,terlambat,izin,sakit,belum_absen']]);
        $tanggal = $request->input('tanggal') ?: Carbon::now('Asia/Jakarta')->toDateString();

        $pesertaList = $this->fetchPesertaByDate($mentor, $tanggal)->get();
        $rekap = $this->buildRekap($pesertaList);

        $pdf = Pdf::loadView('mentor.exports.monitoring-pdf', compact('pesertaList', 'rekap', 'tanggal', 'mentor'))
            ->setPaper('a4', 'landscape');

        return $pdf->download("rekap-absensi-{$tanggal}.pdf");
    }

    public function exportExcel(Request $request)
    {
        $mentor = $request->user();
        $request->validate(['tanggal' => ['nullable', 'date_format:Y-m-d'], 'q' => ['nullable', 'string', 'max:100'], 'status' => ['nullable', 'in:tepat_waktu,terlambat,izin,sakit,belum_absen']]);
        $tanggal = $request->input('tanggal') ?: Carbon::now('Asia/Jakarta')->toDateString();
        $pesertaList = $this->fetchPesertaByDate($mentor, $tanggal)->get();

        $fileName = "rekap-absensi-{$tanggal}.xlsx";
        $tempPath = sys_get_temp_dir().'/'.uniqid('rekap_', true).'.xlsx';

        $writer = SimpleExcelWriter::create($tempPath);

        $writer->addHeader(['No', 'Tanggal', 'Nama Peserta', 'Email', 'No WhatsApp', 'Clock-In', 'Clock-Out', 'Status Kehadiran', 'Terlambat (Menit)', 'Durasi Kerja (Menit)', 'Status Izin', 'Keterangan Izin', 'Status Laporan', 'Ringkasan Kegiatan']);
        foreach ($pesertaList as $index => $peserta) {
            $att = $peserta->attendances->first();
            $log = $peserta->dailyLogs->first();

            $writer->addRow([
                'No' => $index + 1,
                'Tanggal' => $tanggal,
                'Nama Peserta' => self::csvCell($peserta->name),
                'Email' => self::csvCell($peserta->email),
                'No WhatsApp' => self::csvCell($peserta->phone ?? '-'),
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
