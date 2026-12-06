<?php

namespace App\Services;

use App\Mail\GeneralPklNotificationMail;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class NotificationService
{
    public function sendToUser(User $user, string $subject, string $message): void
    {
        if (!empty($user->phone) && config('services.fonnte.token')) {
            $this->sendWhatsApp($user->phone, $message);
        }

        if (!empty($user->email)) {
            $this->sendEmail($user->email, $subject, $message);
        }
    }

    public function sendWhatsApp(string $phone, string $message): bool
    {
        try {
            $response = Http::timeout(10)
                ->withHeaders([
                    'Authorization' => config('services.fonnte.token'),
                ])
                ->post('https://api.fonnte.com/send', [
                    'target' => $phone,
                    'message' => $message,
                    'delay' => '2-4',
                ]);

            return $response->successful();
        } catch (\Throwable $e) {
            Log::warning('Gagal mengirim WA notifikasi PKL: ' . $e->getMessage());
            return false;
        }
    }

    public function sendEmail(string $email, string $subject, string $message): void
    {
        try {
            Mail::to($email)->send(new GeneralPklNotificationMail($subject, $message));
        } catch (\Throwable $e) {
            Log::warning('Gagal mengirim Email notifikasi PKL: ' . $e->getMessage());
        }
    }
}