<?php

namespace App\Services;

use App\Mail\GeneralPklNotificationMail;
use App\Models\Attendance;
use App\Models\NotificationDelivery;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class NotificationService
{
    public function sendToUser(User $user, string $subject, string $message, ?string $eventKey = null, bool $digest = false): void
    {
        if (config('services.fonnte.digest_only') && ! $digest) {
            return;
        }
        $eventKey ??= now('Asia/Jakarta')->toDateString().':'.$subject.':'.$user->id;
        $group = config('services.fonnte.group_id');
        foreach ([$digest ? 'whatsapp_digest' : 'whatsapp', 'email'] as $channel) {
            $enabled = in_array($channel, ['whatsapp', 'whatsapp_digest'], true)
                ? config('services.fonnte.enabled') && ($group || ($user->whatsapp_enabled && $user->phone))
                : config('services.notifications.email_enabled') && $user->email;
            if (! $enabled) {
                continue;
            }
            try {
                NotificationDelivery::firstOrCreate([
                    'event_key' => hash('sha256', $eventKey.':'.(in_array($channel, ['whatsapp', 'whatsapp_digest'], true) && $group ? $group : $user->id).':'.$channel),
                ], [
                    'user_id' => $user->id, 'channel' => $channel, 'subject' => $subject,
                    'message' => $message, 'status' => 'pending',
                ]);
            } catch (\Throwable) {
                Log::error('Notification outbox write failed', ['user_id' => $user->id, 'channel' => $channel]);
            }
        }
    }

    public function attendanceEvent(Attendance $attendance, string $event): void
    {
        $user = $attendance->user;
        $date = $attendance->tanggal->toDateString();
        $label = match ($event) {
            'clock_in' => $attendance->status === 'terlambat' ? 'Clock-In terlambat' : 'Clock-In berhasil',
            'clock_out' => 'Clock-Out berhasil',
            'leave_requested' => 'Pengajuan izin/sakit',
            default => 'Keputusan izin/sakit',
        };
        $message = $label.' untuk '.$user->name.' pada '.$date.' WIB.';
        if ($event === 'leave_decided') {
            $message .= $attendance->status_izin === 'approved' ? ' Pengajuan disetujui.' : ' Pengajuan ditolak.';
        }
        if ($event === 'clock_in' && $attendance->status === 'terlambat') {
            $message .= ' Terlambat '.$attendance->menit_terlambat.' menit.';
        }
        $key = 'attendance:'.$attendance->id.':'.$event.':'.($event === 'leave_decided' ? $attendance->status_izin : 'once');
        $this->sendToUser($user, $label, $message, $key);
        if ($user->mentor && in_array($event, ['clock_in', 'clock_out', 'leave_requested'], true)) {
            $this->sendToUser($user->mentor, $label, $message, $key);
        }
    }

    public function processPending(int $limit = 10): int
    {
        // In-flight requests are not retried without provider idempotency.
        NotificationDelivery::where('status', 'processing')->where('updated_at', '<', now()->subMinutes(5))
            ->update(['status' => 'unknown', 'result_code' => 'worker_interrupted', 'message' => null, 'processed_at' => now()]);
        $count = 0;
        foreach (NotificationDelivery::where('status', 'pending')->orderBy('id')->limit($limit)->get() as $delivery) {
            if (! NotificationDelivery::whereKey($delivery->id)->where('status', 'pending')->update(['status' => 'processing'])) {
                continue;
            }
            $user = $delivery->user;
            $result = ['status' => 'skipped', 'code' => 'disabled'];
            try {
                if (config('services.fonnte.digest_only') && $delivery->channel !== 'whatsapp_digest') {
                    $result = ['status' => 'skipped', 'code' => 'digest_only_mode'];
                } elseif (in_array($delivery->channel, ['whatsapp', 'whatsapp_digest'], true) && config('services.fonnte.enabled') && (config('services.fonnte.group_id') || ($user?->whatsapp_enabled && $user->phone))) {
                    $result = app(FonnteClient::class)->send(config('services.fonnte.group_id') ?: $user->phone, $delivery->message);
                } elseif ($delivery->channel === 'email' && config('services.notifications.email_enabled') && $user?->email) {
                    Mail::to($user->email)->send(new GeneralPklNotificationMail($delivery->subject, $delivery->message));
                    $result = ['status' => 'accepted', 'code' => 'mail_transport_accepted'];
                }
            } catch (\Throwable) {
                $result = ['status' => 'unknown', 'code' => 'transport_outcome_unknown'];
            }
            $delivery->update([
                'status' => $result['status'], 'result_code' => $result['code'], 'provider_id' => $result['id'] ?? null,
                'processed_at' => now(), 'message' => null,
            ]);
            Log::info('Notification processed', ['delivery_id' => $delivery->id, 'status' => $result['status'], 'code' => $result['code']]);
            $count++;
        }

        return $count;
    }
}
