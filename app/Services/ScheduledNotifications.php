<?php

namespace App\Services;

use App\Jobs\SendClockInReminderJob;
use App\Jobs\SendDailyLogReminderJob;
use App\Jobs\SendMentorMorningSummaryJob;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

class ScheduledNotifications
{
    public function tick(NotificationService $notifier): int
    {
        $lock = Cache::lock('notifications:tick', 180);
        if (! $lock->get()) {
            return 0;
        }
        try {
            $now = now('Asia/Jakarta');
            if (config('services.fonnte.digest_only')) {
                app(GroupDailyDigest::class)->enqueue($notifier);
            } elseif ($now->isWeekday()) {
                (new SendClockInReminderJob(minutesBefore: 30))->handle($notifier);
                if ($now->format('H:i') >= '08:15' && $now->format('H:i') < '09:15') {
                    (new SendMentorMorningSummaryJob)->handle($notifier);
                }
                if ($now->format('H:i') >= '23:15') {
                    (new SendDailyLogReminderJob)->handle($notifier);
                }
                // Missing attendance: notify once after the participant's tolerance window.
                User::where('role', 'peserta')->with('mentor')->whereDoesntHave('attendances', fn ($q) => $q->whereDate('tanggal', $now->toDateString())->where(fn ($q) => $q->whereNotNull('clock_in')->orWhere('status_izin', 'approved')))
                    ->chunkById(100, function ($users) use ($now, $notifier) {
                        foreach ($users as $user) {
                            $deadline = $now->copy()->setTimeFromTimeString($user->jam_masuk_standar)->addMinutes($user->toleransi_menit + 1);
                            if ($now->lt($deadline) || $now->gt($deadline->copy()->addHour())) {
                                continue;
                            }
                            $key = 'missing:'.$user->id.':'.$now->toDateString();
                            $message = $user->name.' belum mencatat kehadiran pada '.$now->toDateString().' setelah batas toleransi jam masuk.';
                            $notifier->sendToUser($user, 'Kehadiran belum tercatat', $message, $key);
                            if ($user->mentor) {
                                $notifier->sendToUser($user->mentor, 'Kehadiran belum tercatat', $message, $key);
                            }
                        }
                    });
            }
            $processed = $notifier->processPending(10);
            Cache::put('notifications:last_tick', $now->toIso8601String(), now()->addDays(7));

            return $processed;
        } finally {
            $lock->release();
        }
    }
}
