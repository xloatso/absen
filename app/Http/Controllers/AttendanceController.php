<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\DailyLog;
use App\Models\User;
use App\Services\AttendancePhoto;
use App\Services\EvidenceStorage;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class AttendanceController extends Controller
{
    private const TZ = 'Asia/Jakarta';

    private const PHOTO_RULES = ['required', 'file', 'mimes:jpg,jpeg', 'max:1024', 'dimensions:min_width=320,min_height=240,max_width=1920,max_height=1920'];

    private const PHOTO_MESSAGES = [
        'foto.required' => 'Foto kamera wajib diambil sebelum absen.',
        'foto.mimes' => 'Foto harus berformat JPEG dari kamera.',
        'foto.max' => 'Ukuran foto terlalu besar (maksimal 1 MB). Ambil ulang foto.',
        'foto.dimensions' => 'Ukuran foto tidak sesuai. Ambil ulang foto dengan kamera.',
        'foto.uploaded' => 'Foto gagal diunggah. Coba lagi.',
    ];

    public function index(Request $request)
    {
        $user = $request->user();
        $today = Carbon::now(self::TZ)->toDateString();

        $todayAttendance = Attendance::where('user_id', $user->id)
            ->whereDate('tanggal', $today)
            ->first();

        $request->validate(['from' => ['nullable', 'date_format:Y-m-d'], 'to' => array_filter(['nullable', 'date_format:Y-m-d', $request->filled('from') ? 'after_or_equal:from' : null]), 'status' => ['nullable', 'in:tepat_waktu,terlambat,izin,sakit']]);
        $history = Attendance::with('dailyLog')
            ->where('user_id', $user->id)
            ->when($request->filled('from'), fn ($q) => $q->whereDate('tanggal', '>=', $request->input('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('tanggal', '<=', $request->input('to')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->orderByDesc('tanggal')->paginate(15)->withQueryString();

        $summary = [
            'laporan_terisi' => DailyLog::where('user_id', $user->id)->count(),
            'tepat_waktu' => Attendance::where('user_id', $user->id)->where('status', 'tepat_waktu')->count(),
            'terlambat' => Attendance::where('user_id', $user->id)->where('status', 'terlambat')->count(),
            'izin_sakit' => Attendance::where('user_id', $user->id)->whereIn('status', ['izin', 'sakit'])->count(),
        ];

        return view('peserta.attendance', compact('todayAttendance', 'history', 'summary'));
    }

    public function clockIn(Request $request)
    {
        return $this->withPhoto($request, fn (string $photoPath, bool &$saved, Carbon $now) => $this->performClockIn($request, $photoPath, $saved, $now));
    }

    private function performClockIn(Request $request, string $photoPath, bool &$saved, Carbon $now)
    {
        return DB::transaction(function () use ($request, $photoPath, &$saved, $now) {
            $user = User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            $today = $now->toDateString();

            $attendance = Attendance::where('user_id', $user->id)
                ->whereDate('tanggal', $today)
                ->first();

            if ($attendance && $attendance->clock_in) {
                return back()->with('error', 'Anda sudah melakukan Clock-In hari ini pada '.$attendance->clock_in.'.');
            }

            if ($attendance && in_array($attendance->status, ['izin', 'sakit']) && $attendance->status_izin !== 'rejected') {
                return back()->with('error', 'Status hari ini sudah tercatat sebagai '.strtoupper($attendance->status).'.');
            }

            $batasMasuk = Carbon::createFromFormat('Y-m-d H:i:s', $today.' '.$user->jam_masuk_standar, self::TZ)
                ->addMinutes($user->toleransi_menit);

            $terlambatMenit = 0;
            $status = 'tepat_waktu';

            if ($now->greaterThan($batasMasuk)) {
                $terlambatMenit = (int) ceil($batasMasuk->diffInMinutes($now));
                $status = 'terlambat';
            }

            $attendance ??= new Attendance(['user_id' => $user->id, 'tanggal' => $today]);
            $attendance->fill([
                'clock_in' => $now->format('H:i:s'),
                'status' => $status,
                'menit_terlambat' => $terlambatMenit,
                'ip_clock_in' => $request->ip(),
                'foto_clock_in_path' => $photoPath,
                'status_izin' => null,
                'keterangan_izin' => null,
                'approved_by' => null,
                'approved_at' => null,
                'catatan_mentor' => null,
            ])->save();
            $saved = true;

            DailyLog::where('user_id', $user->id)->whereDate('tanggal', $today)->whereNull('attendance_id')->update(['attendance_id' => $attendance->id]);
            DB::afterCommit(fn () => app(NotificationService::class)->attendanceEvent($attendance, 'clock_in'));

            return back()->with('success', 'Clock-In berhasil dicatat pada '.$now->format('H:i:s').' WIB.');
        });
    }

    public function clockOut(Request $request)
    {
        return $this->withPhoto($request, fn (string $photoPath, bool &$saved, Carbon $now) => $this->performClockOut($request, $photoPath, $saved, $now));
    }

    private function performClockOut(Request $request, string $photoPath, bool &$saved, Carbon $now)
    {
        return DB::transaction(function () use ($request, $photoPath, &$saved, $now) {
            $user = User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            $today = $now->toDateString();

            $attendance = Attendance::where('user_id', $user->id)
                ->whereDate('tanggal', $today)
                ->first();

            if (! $attendance || ! $attendance->clock_in) {
                return back()->with('error', 'Anda belum melakukan Clock-In hari ini.');
            }

            if ($attendance->clock_out) {
                return back()->with('error', 'Anda sudah melakukan Clock-Out pada '.$attendance->clock_out.'.');
            }

            $clockInTime = Carbon::createFromFormat('Y-m-d H:i:s', $today.' '.$attendance->clock_in, self::TZ);
            $durasiMenit = (int) floor($clockInTime->diffInMinutes($now));

            $attendance->update([
                'clock_out' => $now->format('H:i:s'),
                'durasi_kerja_menit' => $durasiMenit,
                'ip_clock_out' => $request->ip(),
                'foto_clock_out_path' => $photoPath,
            ]);
            $saved = true;

            DB::afterCommit(fn () => app(NotificationService::class)->attendanceEvent($attendance, 'clock_out'));

            return back()->with('success', 'Clock-Out berhasil dicatat. Jangan lupa isi laporan harian sebelum pukul 00:00 WIB.');
        });
    }

    /**
     * Validate and store the camera photo outside the DB transaction, then remove it again
     * if the attendance was not recorded (duplicate, leave lock, or an error).
     */
    private function withPhoto(Request $request, callable $record)
    {
        $data = $request->validate([
            'foto' => self::PHOTO_RULES,
            'gps' => ['required', 'array:latitude,longitude,accuracy'],
            'gps.latitude' => ['required', 'numeric', 'between:-90,90'],
            'gps.longitude' => ['required', 'numeric', 'between:-180,180'],
            'gps.accuracy' => ['required', 'numeric', 'between:0,50000000'],
        ], self::PHOTO_MESSAGES + [
            'gps.required' => 'Lokasi (GPS) wajib tersedia. Aktifkan GPS lalu ambil ulang foto.',
            'gps.*' => 'Data lokasi (GPS) tidak valid. Aktifkan GPS lalu ambil ulang foto.',
        ]);

        $storage = app(EvidenceStorage::class);

        try {
            $now = Carbon::now(self::TZ);
            $jpeg = app(AttendancePhoto::class)->normalize($request->file('foto'), $now, $data['gps'] ?? null);
            $photoPath = $storage->storeContents($jpeg, 'jpg', 'image/jpeg', EvidenceStorage::FOLDER_PHOTO);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::warning('Attendance photo storage failed', ['user_id' => $request->user()->id, 'error' => $e::class]);

            return back()->with('error', 'Foto gagal disimpan. Absensi belum tercatat, silakan coba lagi.');
        }

        $saved = false;

        try {
            $response = $record($photoPath, $saved, $now);
        } catch (\Throwable $e) {
            $storage->deleteQuietly($photoPath);

            throw $e;
        }

        if (! $saved) {
            $storage->deleteQuietly($photoPath);
        }

        return $response;
    }

    public function storeLeave(Request $request)
    {
        return DB::transaction(function () use ($request) {
            $validated = $request->validate([
                'tanggal' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.Carbon::now(self::TZ)->toDateString()],
                'jenis' => ['required', 'in:izin,sakit'],
                'keterangan' => ['required', 'string', 'max:255'],
                'bukti' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
            ]);

            $user = User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            $existing = Attendance::where('user_id', $user->id)
                ->whereDate('tanggal', $validated['tanggal'])
                ->first();

            if ($existing && ($existing->clock_in || $existing->status_izin === 'approved')) {
                return back()->withInput()->withErrors(['tanggal' => 'Absensi atau izin yang sudah disetujui tidak dapat ditimpa.']);
            }

            $path = $request->hasFile('bukti')
                ? app(EvidenceStorage::class)->store($request->file('bukti'))
                : $existing?->bukti_izin_path;

            $previousPath = $existing?->bukti_izin_path;
            $attendance = $existing ?? new Attendance(['user_id' => $user->id, 'tanggal' => $validated['tanggal']]);
            $attendance->fill([
                'status' => $validated['jenis'],
                'keterangan_izin' => $validated['keterangan'],
                'bukti_izin_path' => $path,
                'status_izin' => 'pending',
                'approved_by' => null,
                'approved_at' => null,
                'catatan_mentor' => null,
            ])->save();

            DB::afterCommit(fn () => app(NotificationService::class)->attendanceEvent($attendance, 'leave_requested'));
            if ($previousPath && $previousPath !== $path) {
                DB::afterCommit(function () use ($previousPath, $attendance) {
                    try {
                        app(EvidenceStorage::class)->delete($previousPath);
                    } catch (\Throwable) {
                        Log::warning('Previous evidence cleanup failed', ['attendance_id' => $attendance->id]);
                    }
                });
            }

            return back()->with('success', 'Pengajuan '.$validated['jenis'].' berhasil dikirim dan menunggu persetujuan mentor.');
        });
    }

    public function evidence(Request $request, Attendance $attendance)
    {
        abort_unless($attendance->user_id === $request->user()->id ||
            ($request->user()->isMentor() && $attendance->user->mentor_id === $request->user()->id), 403);
        abort_unless($attendance->bukti_izin_path, 404);

        return app(EvidenceStorage::class)->download($attendance->bukti_izin_path);
    }

    public function photo(Request $request, Attendance $attendance, string $jenis)
    {
        abort_unless($attendance->user_id === $request->user()->id ||
            ($request->user()->isMentor() && $attendance->user->mentor_id === $request->user()->id), 403);
        abort_unless(in_array($jenis, ['masuk', 'pulang'], true), 404);

        $path = $jenis === 'masuk' ? $attendance->foto_clock_in_path : $attendance->foto_clock_out_path;
        abort_unless($path, 404);

        return app(EvidenceStorage::class)->image($path);
    }
}
