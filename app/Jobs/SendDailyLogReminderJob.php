<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendDailyLogReminderJob implements ShouldQueue
{
    use Queueable;

    public function handle(NotificationService $notifier): void
    {
        $today = Carbon::now('Asia/Jakarta')->toDateString();

        $pesertaBelumLapor = User::where('role', 'peserta')
            ->whereHas('attendances', function ($q) use ($today) {
                $q->whereDate('tanggal', $today)
                    ->whereIn('status', ['tepat_waktu', 'terlambat'])
                    ->whereNotNull('clock_in');
            })
            ->whereDoesntHave('dailyLogs', function ($q) use ($today) {
                $q->whereDate('tanggal', $today);
            })
            ->get();

        foreach ($pesertaBelumLapor as $peserta) {
            $pesan = "Pengingat PKL untuk {$peserta->name} ({$today}): Batas pengisian laporan harian pukul 00:00 WIB. Segera lengkapi laporan kegiatan hari ini sebelum batas waktu berakhir.";

            $notifier->sendToUser(
                $peserta,
                'Pengingat Laporan Harian PKL (Batas 00:00 WIB)',
                $pesan
            );
        }
    }
}
