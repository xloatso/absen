<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\NotificationDelivery;
use App\Models\User;
use App\Services\NotificationService;
use App\Services\ScheduledNotifications;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GroupDailyDigestTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_only_one_weekday_digest_is_sent_at_configured_time(): void
    {
        config(['services.fonnte.digest_only' => true, 'services.fonnte.digest_time' => '16:30', 'services.fonnte.group_id' => '123456@g.us', 'services.fonnte.enabled' => true, 'services.fonnte.token' => 'fake']);
        Http::fake(['*' => Http::response(['status' => true])]);
        $mentor = User::factory()->create(['role' => 'mentor']);
        $student = User::factory()->create(['name' => 'Peserta Uji', 'mentor_id' => $mentor->id]);
        $att = Attendance::create(['user_id' => $student->id, 'tanggal' => '2026-12-10', 'clock_in' => '08:30:00', 'status' => 'terlambat']);
        $early = User::factory()->create(['name' => 'Peserta Pagi', 'mentor_id' => $mentor->id]);
        Attendance::create(['user_id' => $early->id, 'tanggal' => '2026-12-10', 'clock_in' => '07:30:00', 'clock_out' => '16:00:00', 'status' => 'tepat_waktu']);
        $service = app(NotificationService::class);
        $scheduler = app(ScheduledNotifications::class);
        $service->attendanceEvent($att, 'clock_in');
        $this->assertDatabaseCount('notification_deliveries', 0);
        Carbon::setTestNow(Carbon::parse('2026-12-10 16:29:00', 'Asia/Jakarta'));
        $scheduler->tick($service);
        Http::assertNothingSent();
        Carbon::setTestNow(Carbon::parse('2026-12-10 16:30:00', 'Asia/Jakarta'));
        $scheduler->tick($service);
        Http::assertSentCount(1);
        Http::assertSent(fn ($r) => $r['target'] === '123456@g.us' && str_contains($r['message'], 'Kamis, 10 Desember 2026') && str_contains($r['message'], 'Terlambat: *1* - Peserta Uji') && str_contains($r['message'], 'Tepat waktu: *1* - Peserta Pagi') && str_contains($r['message'], 'Sudah absen: *2*') && str_contains($r['message'], 'LAPORAN HARI INI'));
        Carbon::setTestNow(Carbon::parse('2026-12-10 16:45:00', 'Asia/Jakarta'));
        $scheduler->tick($service);
        Http::assertSentCount(1);
        Carbon::setTestNow(Carbon::parse('2026-12-12 16:30:00', 'Asia/Jakarta'));
        $scheduler->tick($service);
        Http::assertSentCount(1);
        Carbon::setTestNow(Carbon::parse('2026-12-14 16:30:00', 'Asia/Jakarta'));
        $scheduler->tick($service);
        Http::assertSentCount(2);
    }

    public function test_old_pending_individual_messages_are_skipped_in_digest_mode(): void
    {
        $user = User::factory()->create();
        NotificationDelivery::create(['user_id' => $user->id, 'event_key' => str_repeat('a', 64), 'channel' => 'whatsapp', 'subject' => 'Clock-In', 'message' => 'Old event', 'status' => 'pending']);
        config(['services.fonnte.digest_only' => true]);
        Http::fake();
        app(NotificationService::class)->processPending();
        Http::assertNothingSent();
        $this->assertDatabaseHas('notification_deliveries', ['status' => 'skipped', 'result_code' => 'digest_only_mode']);
    }
}
