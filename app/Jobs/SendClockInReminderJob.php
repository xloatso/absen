<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;

class SendClockInReminderJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public int $minutesBefore = 15
    ) {}

    public function handle(NotificationService $notifier): void
    {
        $now = Carbon::now('Asia/Jakarta');

        if ($now->isWeekend()) {
            return;
        }

        $today = $now->toDateString();

        $pesertaList = User::where('role', 'peserta')
            ->with(['attendances' => fn ($q) => $q->whereDate('tanggal', $today)])
            ->get();

        foreach ($pesertaList as $peserta) {
            if (empty($peserta->jam_masuk_standar)) {
                continue;
            }

            $jamMasuk = Carbon::createFromFormat(
                'Y-m-d H:i:s',
                $today . ' ' . $peserta->jam_masuk_standar,
                'Asia/Jakarta'
            );

            $windowStart = $jamMasuk->copy()->subMinutes($this->minutesBefore);
            $windowEnd = $windowStart->copy()->addMinutes(4)->endOfMinute();

            if (! $now->betweenIncluded($windowStart, $windowEnd)) {
                continue;
            }

            $att = $peserta->attendances->first();

            // Jangan kirim jika sudah Clock-In atau izin/sakit sudah disetujui
            if ($att) {
                $alreadyClockedIn = $att->clock_in !== null
                    || in_array($att->status, ['tepat_waktu', 'terlambat'], true);

                $approvedLeave = in_array($att->status, ['izin', 'sakit'], true)
                    && $att->status_izin === 'approved';

                if ($alreadyClockedIn || $approvedLeave) {
                    continue;
                }
            }

            $dedupKey = "pkl:clockin-reminder:{$peserta->id}:{$today}";
            if (! Cache::add($dedupKey, true, $now->copy()->endOfDay())) {
                continue;
            }

            $jamDisplay = substr($peserta->jam_masuk_standar, 0, 5);
            $pesan = "Pengingat Absensi PKL ({$today}): {$this->minutesBefore} menit lagi jam masuk standar Anda ({$jamDisplay} WIB). Segera lakukan Clock-In tepat waktu.";

            $notifier->sendToUser(
                $peserta,
                'Pengingat Clock-In PKL',
                $pesan
            );
        }
    }
}
