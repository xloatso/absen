<?php

namespace App\Http\Controllers;

use App\Models\NotificationDelivery;
use App\Services\FonnteClient;
use App\Support\PhoneNumber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;

class NotificationSettingsController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('manage-notifications');
        $deliveries = NotificationDelivery::whereHas('user', fn ($q) => $q->where('id', $request->user()->id)->orWhere('mentor_id', $request->user()->id))->latest()->paginate(20);

        return view('mentor.notifications', [
            'deliveries' => $deliveries,
            'configured' => (bool) config('services.fonnte.token'),
            'enabled' => (bool) config('services.fonnte.enabled'),
            'testConfigured' => (bool) config('services.fonnte.test_number'),
            'heartbeat' => Cache::get('notifications:last_tick'),
        ]);
    }

    public function connection(FonnteClient $client)
    {
        Gate::authorize('manage-notifications');
        $result = $client->device();
        $message = match ($result['status']) {
            'connected' => 'Perangkat WhatsApp terhubung.',
            'disconnected' => 'Perangkat belum terhubung. Hubungkan perangkat di dashboard Fonnte.',
            'unconfigured' => 'Token Fonnte belum dikonfigurasi.',
            default => 'Pemeriksaan gagal. Periksa token, koneksi, dan status layanan Fonnte.',
        };

        return back()->with($result['status'] === 'connected' ? 'success' : 'error', $message);
    }

    public function test(Request $request, FonnteClient $client)
    {
        Gate::authorize('manage-notifications');
        $request->validate(['consent' => ['accepted'], 'request_id' => ['required', 'uuid']]);
        $number = PhoneNumber::normalize(config('services.fonnte.test_number'));
        if (! $number || ! config('services.fonnte.token')) {
            return back()->with('error', 'Token atau nomor uji yang diizinkan belum dikonfigurasi.');
        }
        if (! Cache::add('fonnte-test:'.$request->user()->id.':'.$request->request_id, true, now()->addDay())) {
            return back()->with('error', 'Permintaan uji ini sudah diproses. Pesan tidak dikirim ulang.');
        }
        $result = $client->send($number, 'Pesan uji Sistem Absensi PKL. Dikirim atas persetujuan administrator.');
        NotificationDelivery::create([
            'user_id' => $request->user()->id, 'event_key' => hash('sha256', 'test:'.$request->request_id),
            'channel' => 'whatsapp', 'subject' => 'Uji koneksi', 'status' => $result['status'],
            'result_code' => $result['code'], 'provider_id' => $result['id'] ?? null, 'processed_at' => now(),
        ]);

        return back()->with($result['status'] === 'accepted' ? 'success' : 'error', $result['status'] === 'accepted'
            ? 'Pesan diterima antrean Fonnte. Penerimaan di perangkat belum dikonfirmasi.'
            : 'Pesan uji belum terkonfirmasi. Periksa status pengiriman di bawah.');
    }
}
