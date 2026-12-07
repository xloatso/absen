<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\DailyLog;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    private const TZ = 'Asia/Jakarta';

    public function index(Request $request)
    {
        $user = $request->user();
        $today = Carbon::now(self::TZ)->toDateString();

        $todayAttendance = Attendance::where('user_id', $user->id)
            ->whereDate('tanggal', $today)
            ->first();

        $history = Attendance::with('dailyLog')
            ->where('user_id', $user->id)
            ->orderByDesc('tanggal')
            ->paginate(15);

        $summary = [
            'tepat_waktu' => Attendance::where('user_id', $user->id)->where('status', 'tepat_waktu')->count(),
            'terlambat' => Attendance::where('user_id', $user->id)->where('status', 'terlambat')->count(),
            'izin_sakit' => Attendance::where('user_id', $user->id)->whereIn('status', ['izin', 'sakit'])->count(),
            'laporan_terisi' => DailyLog::where('user_id', $user->id)->count(),
        ];

        return view('peserta.attendance', compact('todayAttendance', 'history', 'summary'));
    }

    public function clockIn(Request $request)
    {
        $user = $request->user();
        $now = Carbon::now(self::TZ);
        $today = $now->toDateString();

        $attendance = Attendance::where('user_id', $user->id)
            ->whereDate('tanggal', $today)
            ->first();

        if ($attendance && $attendance->clock_in) {
            return back()->with('error', 'Anda sudah melakukan Clock-In hari ini pada ' . $attendance->clock_in . '.');
        }

        if ($attendance && in_array($attendance->status, ['izin', 'sakit']) && $attendance->status_izin === 'approved') {
            return back()->with('error', 'Status hari ini sudah tercatat sebagai ' . strtoupper($attendance->status) . '.');
        }

        $batasMasuk = Carbon::createFromFormat('Y-m-d H:i:s', $today . ' ' . $user->jam_masuk_standar, self::TZ)
            ->addMinutes($user->toleransi_menit);

        $terlambatMenit = 0;
        $status = 'tepat_waktu';

        if ($now->greaterThan($batasMasuk)) {
            $terlambatMenit = $batasMasuk->diffInMinutes($now);
            $status = 'terlambat';
        }

        Attendance::updateOrCreate(
            ['user_id' => $user->id, 'tanggal' => $today],
            [
                'clock_in' => $now->format('H:i:s'),
                'status' => $status,
                'menit_terlambat' => $terlambatMenit,
                'ip_clock_in' => $request->ip(),
            ]
        );

        return back()->with('success', 'Clock-In berhasil dicatat pada ' . $now->format('H:i:s') . ' WIB.');
    }

    public function clockOut(Request $request)
    {
        $user = $request->user();
        $now = Carbon::now(self::TZ);
        $today = $now->toDateString();

        $attendance = Attendance::where('user_id', $user->id)
            ->whereDate('tanggal', $today)
            ->first();

        if (!$attendance || !$attendance->clock_in) {
            return back()->with('error', 'Anda belum melakukan Clock-In hari ini.');
        }

        if ($attendance->clock_out) {
            return back()->with('error', 'Anda sudah melakukan Clock-Out pada ' . $attendance->clock_out . '.');
        }

        $clockInTime = Carbon::createFromFormat('Y-m-d H:i:s', $today . ' ' . $attendance->clock_in, self::TZ);
        $durasiMenit = $clockInTime->diffInMinutes($now);

        $attendance->update([
            'clock_out' => $now->format('H:i:s'),
            'durasi_kerja_menit' => $durasiMenit,
            'ip_clock_out' => $request->ip(),
        ]);

        return back()->with('success', 'Clock-Out berhasil dicatat. Jangan lupa isi laporan harian sebelum pukul 00:00 WIB.');
    }

    public function storeLeave(Request $request)
    {
        $validated = $request->validate([
            'tanggal' => ['required', 'date'],
            'jenis' => ['required', 'in:izin,sakit'],
            'keterangan' => ['required', 'string', 'max:1000'],
            'bukti' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
        ]);

        $user = $request->user();
        $existing = Attendance::where('user_id', $user->id)
            ->whereDate('tanggal', $validated['tanggal'])
            ->first();

        if ($existing && $existing->clock_in !== null) {
            return back()
                ->withInput()
                ->withErrors([
                    'tanggal' => 'Pengajuan izin atau sakit tidak dapat dilakukan karena Anda sudah melakukan Clock-In pada tanggal tersebut.',
                ]);
        }

        $path = $request->hasFile('bukti')
            ? $request->file('bukti')->store('bukti-izin', 'public')
            : $existing?->bukti_izin_path;

        $payload = [
            'status' => $validated['jenis'],
            'keterangan_izin' => $validated['keterangan'],
            'bukti_izin_path' => $path,
            'status_izin' => 'pending',
        ];

        if ($existing) {
            $existing->update($payload);
        } else {
            Attendance::create(array_merge([
                'user_id' => $user->id,
                'tanggal' => $validated['tanggal'],
            ], $payload));
        }

        return back()->with('success', 'Pengajuan ' . $validated['jenis'] . ' berhasil dikirim dan menunggu persetujuan mentor.');
    }
}