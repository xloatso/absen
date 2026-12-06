<?php

namespace App\Http\Controllers\Mentor;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\DailyLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MonitoringController extends Controller
{
    public function index(Request $request)
    {
        $mentor = $request->user();
        $tanggal = $request->input('tanggal', Carbon::now('Asia/Jakarta')->toDateString());

        $pesertaList = User::where('role', 'peserta')
            ->where('mentor_id', $mentor->id)
            ->with([
                'attendances' => fn ($q) => $q->whereDate('tanggal', $tanggal),
                'dailyLogs' => fn ($q) => $q->whereDate('tanggal', $tanggal),
            ])
            ->orderBy('name')
            ->get();

        $rekap = [
            'total_peserta' => $pesertaList->count(),
            'hadir' => $pesertaList->filter(fn ($u) => optional($u->attendances->first())->status === 'hadir')->count(),
            'terlambat' => $pesertaList->filter(fn ($u) => optional($u->attendances->first())->status === 'terlambat')->count(),
            'izin_sakit' => $pesertaList->filter(fn ($u) => in_array(optional($u->attendances->first())->status, ['izin', 'sakit']))->count(),
            'belum_absen' => $pesertaList->filter(fn ($u) => $u->attendances->isEmpty())->count(),
        ];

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
        $request->validate([
            'status_verifikasi' => ['required', 'in:disetujui,ditolak'],
            'catatan_mentor' => ['nullable', 'string', 'max:500'],
        ]);

        $attendance->loadMissing('user');
        if ($attendance->user->mentor_id !== $request->user()->id) {
            abort(403);
        }

        $attendance->update([
            'status_verifikasi' => $request->status_verifikasi,
            'catatan_mentor' => $request->catatan_mentor,
            'verified_by' => $request->user()->id,
            'verified_at' => Carbon::now('Asia/Jakarta'),
        ]);

        return back()->with('success', 'Status kehadiran berhasil diperbarui.');
    }

    public function validateDailyLog(Request $request, DailyLog $dailyLog)
    {
        $request->validate([
            'status_validasi' => ['required', 'in:disetujui,revisi'],
            'catatan_mentor' => ['nullable', 'string', 'max:500'],
        ]);

        $dailyLog->loadMissing('user');
        if ($dailyLog->user->mentor_id !== $request->user()->id) {
            abort(403);
        }

        $dailyLog->update([
            'status_validasi' => $request->status_validasi,
            'catatan_mentor' => $request->catatan_mentor,
            'validated_by' => $request->user()->id,
            'validated_at' => Carbon::now('Asia/Jakarta'),
        ]);

        return back()->with('success', 'Laporan harian berhasil divalidasi.');
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $mentor = $request->user();
        $tanggal = $request->input('tanggal', Carbon::now('Asia/Jakarta')->toDateString());
        $fileName = "rekap-absensi-{$tanggal}.csv";

        $pesertaList = User::where('role', 'peserta')
            ->where('mentor_id', $mentor->id)
            ->with(['attendances' => fn ($q) => $q->whereDate('tanggal', $tanggal)])
            ->orderBy('name')
            ->get();

        return response()->streamDownload(function () use ($pesertaList, $tanggal) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Tanggal', 'Nama Peserta', 'Email', 'No HP', 'Jam Masuk', 'Jam Pulang', 'Status', 'Verifikasi']);

            foreach ($pesertaList as $peserta) {
                $att = $peserta->attendances->first();
                fputcsv($handle, [
                    $tanggal,
                    $peserta->name,
                    $peserta->email,
                    $peserta->phone,
                    optional($att)->jam_masuk ?? '-',
                    optional($att)->jam_pulang ?? '-',
                    optional($att)->status ?? 'belum_absen',
                    optional($att)->status_verifikasi ?? '-',
                ]);
            }

            fclose($handle);
        }, $fileName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}