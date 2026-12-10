<?php

namespace App\Services;

use App\Support\PhoneNumber;
use Illuminate\Support\Facades\Http;

class FonnteClient
{
    public function device(): array
    {
        if (! config('services.fonnte.token')) {
            return ['status' => 'unconfigured', 'code' => 'missing_token'];
        }
        try {
            $response = $this->request()->post('https://api.fonnte.com/device');
            if (! $response->successful() || $response->json('status') !== true) {
                return ['status' => 'failed', 'code' => 'device_check_failed'];
            }

            return ['status' => $response->json('device_status') === 'connect' ? 'connected' : 'disconnected', 'code' => 'device_checked'];
        } catch (\Throwable) {
            return ['status' => 'failed', 'code' => 'network_error'];
        }
    }

    public function send(string $phone, string $message): array
    {
        if (! config('services.fonnte.token')) {
            return ['status' => 'skipped', 'code' => 'missing_token'];
        }
        try {
            $phone = preg_match('/^\d+(?:-\d+)?@g\.us$/D', $phone) ? $phone : PhoneNumber::normalize($phone);
        } catch (\Throwable) {
            return ['status' => 'failed', 'code' => 'invalid_phone'];
        }
        if (! $phone) {
            return ['status' => 'failed', 'code' => 'invalid_phone'];
        }
        try {
            // Never automatically retry: a timeout may occur AFTER provider acceptance.
            $response = $this->request()->post('https://api.fonnte.com/send', [
                'target' => $phone, 'message' => $message, 'countryCode' => '62', 'connectOnly' => true,
            ]);
            if (! $response->successful() || $response->json('status') !== true) {
                return ['status' => 'failed', 'code' => 'provider_rejected'];
            }
            $ids = $response->json('id', []);
            $id = is_array($ids) && isset($ids[0]) && is_scalar($ids[0]) ? substr((string) $ids[0], 0, 100) : null;

            // API acceptance is not proof of delivery to the recipient.
            return ['status' => 'accepted', 'code' => 'provider_queued', 'id' => $id];
        } catch (\Throwable) {
            return ['status' => 'unknown', 'code' => 'network_outcome_unknown'];
        }
    }

    private function request()
    {
        return Http::withHeaders(['Authorization' => config('services.fonnte.token')])
            ->asForm()->acceptJson()->withoutRedirecting()->connectTimeout(3)->timeout(10);
    }
}
