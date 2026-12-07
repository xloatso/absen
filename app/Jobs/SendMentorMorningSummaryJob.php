<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendMentorMorningSummaryJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(NotificationService $notifier): void
    {
        $today = Carbon::now('Asia/Jakarta');
        $yesterday = $today->copy()->subDay();

        $mentors = User::where('role', 'mentor')
            ->with(['peserta' => function ($query) use ($today, $yesterday) {
                $query->with([
                    'attendances' => fn ($q) => $q->whereDate('tanggal', $today->toDateString()),
                    'dailyLogs' => fn ($q) => $q->whereDate('tanggal', $yesterday->toDateString()),
                ]);
            }])
            ->get();

        foreach ($mentors as $mentor) {
            if ($mentor->peserta->isEmpty()) {
                continue;
            }

            $total = $mentor->peserta->count();
            $hadir = 0;
            $terlambat = 0;
            $izinSakit = 0;
            $belumAbsen = [];
            $belumLogKemarin = [];

            foreach ($mentor->peserta as $peserta) {
                $att = $peserta->attendances->first();

                if (! $att) {
                    $belumAbsen[] = $peserta->name;
                } elseif (in_array($att->status, ['tepat_waktu', 'hadir'], true)) {
                    $hadir++;
                } elseif ($att->status === 'terlambat') {
                    $terlambat++;
                } elseif (in_array($att->status, ['izin', 'sakit'])) {
                    $izinSakit++;
                }

                if ($peserta->dailyLogs->isEmpty()) {
                    $belumLogKemarin[] = $peserta->name;
                }
            }

            $listBelumAbsen = empty($belumAbsen) ? 'Semua sudah absen' : implode(', ', $belumAbsen);
            $listBelumLog = empty($belumLogKemarin) ? 'Semua sudah melapor' : implode(', ', $belumLogKemarin);

            $subject = "PKL Executive Brief • {$today->format('d M Y')}";
            $message = implode("\n", [
                "✦ *PKL ATTENDANCE & LOGBOOK BRIEF*",
                "━━━━━━━━━━━━━━━━━━━━━━",
                "Yth. *{$mentor->name}*",
                "Ringkasan pagi *{$today->translatedFormat('l, d F Y')}* • *{$today->format('H:i')} WIB*",
                "",
                "*RINGKASAN KEHADIRAN HARI INI*",
                "• Total Peserta : *{$total}*",
                "• Hadir         : *{$hadir}*",
                "• Terlambat     : *{$terlambat}*",
                "• Izin / Sakit  : *{$izinSakit}*",
                "• Belum Absen   : *" . count($belumAbsen) . "* — _{$listBelumAbsen}_",
                "",
                "*LAPORAN HARIAN KEMARIN*",
                "• Belum Lapor   : *" . count($belumLogKemarin) . "* — _{$listBelumLog}_",
                "",
                "━━━━━━━━━━━━━━━━━━━━━━",
                "_Dikirim otomatis oleh Sistem Absensi PKL_",
            ]);

            $notifier->sendToUser($mentor, $subject, $message);
        }
    }
}