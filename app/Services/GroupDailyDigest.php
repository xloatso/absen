<?php

namespace App\Services;

use App\Models\User;

class GroupDailyDigest
{
    public function enqueue(NotificationService $notifier): void
    {
        $now = now('Asia/Jakarta');
        $time = config('services.fonnte.digest_time', '16:30');
        if (! preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D', $time) || ! $now->isWeekday()) {
            return;
        }
        $scheduled = $now->copy()->setTimeFromTimeString($time.':00');
        if ($now->lt($scheduled) || $now->gte($scheduled->copy()->addHour())) {
            return;
        }
        if (! config('services.fonnte.group_id')) {
            return;
        }
        $mentor = User::where('role', 'mentor')->orderBy('id')->first();
        if (! $mentor) {
            return;
        }
        $date = $now->toDateString();
        $users = User::where('role', 'peserta')->with([
            'attendances' => fn ($q) => $q->whereDate('tanggal', $date),
            'dailyLogs' => fn ($q) => $q->whereDate('tanggal', $date),
        ])->get();
        if ($users->isEmpty()) {
            return;
        }
        $onTime = $late = [];
        $leave = $pending = $out = $logs = 0;
        $absent = $missingLogs = [];
        foreach ($users as $user) {
            $att = $user->attendances->first();
            if ($att?->clock_in) {
                if ($att->status === 'terlambat') {
                    $late[] = $this->plain($user->name);
                } else {
                    $onTime[] = $this->plain($user->name);
                }
                if ($att->clock_out) {
                    $out++;
                }
            } elseif ($att?->status_izin === 'approved') {
                $leave++;
            } else {
                $absent[] = $this->plain($user->name);
                if ($att?->status_izin === 'pending') {
                    $pending++;
                }
            }
            if ($user->dailyLogs->isNotEmpty()) {
                $logs++;
            } else {
                $missingLogs[] = $this->plain($user->name);
            }
        }
        $list = fn ($names) => $names ? implode(', ', array_slice($names, 0, 50)).(count($names) > 50 ? ' (dan peserta lainnya)' : '') : '-';
        $message = implode("\n", [
            '*REKAP ABSENSI & LAPORAN PKL*',
            '----------------------',
            'Yth. Mentor dan peserta PKL',
            '*'.$now->copy()->locale('id')->translatedFormat('l, d F Y').'* | '.$now->format('H:i').' WIB',
            '', '*KEHADIRAN HARI INI*',
            '- Total peserta: *'.$users->count().'*',
            '- Sudah absen: *'.(count($onTime) + count($late)).'*',
            '- Tepat waktu: *'.count($onTime).'* - '.$list($onTime),
            '- Terlambat: *'.count($late).'* - '.$list($late),
            '- Izin/sakit disetujui: *'.$leave.'*',
            '- Pengajuan menunggu: *'.$pending.'*',
            '- Sudah pulang: *'.$out.'*',
            '- Belum absen: *'.count($absent).'* - '.$list($absent),
            '', '*LAPORAN HARI INI*',
            '- Sudah mengisi: *'.$logs.'*',
            '- Belum mengisi: *'.count($missingLogs).'* - '.$list($missingLogs),
            '', '_Data hingga waktu rekap. Laporan masih dapat diisi sampai 00.00 WIB._',
            '_Dikirim otomatis oleh Sistem Absensi PKL_',
        ]);
        $notifier->sendToUser($mentor, 'Rekap PKL '.$date, $message, 'group-digest:'.$date, true);
    }

    private function plain(string $text): string
    {
        return str_replace(["\r", "\n", '*', '_', '~', '`'], ' ', $text);
    }
}
