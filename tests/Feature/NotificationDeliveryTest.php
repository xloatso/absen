<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\User;
use App\Services\FonnteClient;
use App\Services\NotificationService;
use App\Support\PhoneNumber;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class NotificationDeliveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_group_routes_once_per_event_and_deduplicates_changing_summary(): void
    {
        $user = $this->user();
        $mentor = User::factory()->create(['role' => 'mentor']);
        config(['services.fonnte.group_id' => '120363000000001@g.us']);
        Http::fake(['*' => Http::response(['status' => true, 'id' => ['group-test']])]);
        $service = app(NotificationService::class);
        $service->sendToUser($user, 'Clock-In', 'Event for participant', 'attendance:1:clock-in');
        $service->sendToUser($mentor, 'Clock-In', 'Event for participant', 'attendance:1:clock-in');
        $service->sendToUser($mentor, 'Morning summary', 'First summary');
        $service->sendToUser($mentor, 'Morning summary', 'Updated summary at later time');
        $this->assertDatabaseCount('notification_deliveries', 2);
        $service->processPending();
        $service->processPending();
        Http::assertSentCount(2);
        Http::assertSent(fn ($request) => $request['target'] === '120363000000001@g.us');
    }

    private function user(): User
    {
        config(['services.fonnte.enabled' => true, 'services.fonnte.token' => 'fake-token']);

        return User::factory()->create(['phone' => '6281234567890', 'whatsapp_enabled' => true]);
    }

    public function test_phone_normalization_and_device_connection_states(): void
    {
        $this->assertSame('6281234567890', PhoneNumber::normalize('+62 812-3456-7890'));
        $this->assertSame('6281234567890', PhoneNumber::normalize('081234567890'));
        $this->assertSame('unconfigured', app(FonnteClient::class)->device()['status']);
        config(['services.fonnte.token' => 'fake-token']);
        Http::fakeSequence()->push(['status' => true, 'device_status' => 'disconnect'])->push(['status' => true, 'device_status' => 'connect'])->push(['status' => false]);
        $client = app(FonnteClient::class);
        $this->assertSame('disconnected', $client->device()['status']);
        $this->assertSame('connected', $client->device()['status']);
        $this->assertSame('failed', $client->device()['status']);
    }

    public function test_http_200_with_false_status_is_failure_and_acceptance_is_not_delivery(): void
    {
        $this->user();
        Http::fakeSequence()->push(['status' => false], 200)->push(['status' => true, 'id' => ['123'], 'process' => 'pending'], 200)->push(['status' => true], 500);
        $client = app(FonnteClient::class);
        $this->assertSame('failed', $client->send('081234567890', 'Hello')['status']);
        $accepted = $client->send('081234567890', 'Hello');
        $this->assertSame('accepted', $accepted['status']);
        $this->assertSame('123', $accepted['id']);
        $this->assertSame('failed', $client->send('081234567890', 'Hello')['status']);
        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'fake-token') && $request['target'] === '6281234567890');
    }

    public function test_outbox_encrypts_payload_deduplicates_and_never_retries_accepted_requests(): void
    {
        $user = $this->user();
        Http::fake(['*' => Http::response(['status' => true, 'id' => ['123']])]);
        $service = app(NotificationService::class);
        $service->sendToUser($user, 'Test', 'Private message', 'same-event');
        $service->sendToUser($user, 'Test', 'Private message', 'same-event');
        $this->assertDatabaseCount('notification_deliveries', 1);
        $this->assertNotSame('Private message', DB::table('notification_deliveries')->value('message'));
        Http::assertNothingSent();
        $service->processPending();
        $service->processPending();
        Http::assertSentCount(1);
        $this->assertDatabaseHas('notification_deliveries', ['status' => 'accepted', 'message' => null]);
    }

    public function test_timeout_is_unknown_not_retried_and_attendance_survives(): void
    {
        $user = $this->user();
        Http::fake(fn () => throw new ConnectionException('secret-token-and-phone-must-not-be-logged'));
        $att = Attendance::create(['user_id' => $user->id, 'tanggal' => now()->toDateString(), 'status' => 'tepat_waktu', 'clock_in' => '08:00:00']);
        $service = app(NotificationService::class);
        $service->attendanceEvent($att, 'clock_in');
        $service->processPending();
        $this->assertDatabaseHas('notification_deliveries', ['status' => 'unknown', 'result_code' => 'network_outcome_unknown', 'message' => null]);
        $this->assertDatabaseHas('attendances', ['id' => $att->id, 'clock_in' => '08:00:00']);
        $this->assertSame(0, $service->processPending());
    }

    public function test_notification_settings_and_test_message_are_restricted(): void
    {
        $user = $this->user();
        $mentor = User::factory()->create(['role' => 'mentor']);
        $this->actingAs($user)->get(route('mentor.notifications'))->assertForbidden();
        $this->actingAs($mentor)->get(route('mentor.notifications'))->assertForbidden();
        config(['services.fonnte.admin_emails' => [$mentor->email], 'services.fonnte.test_number' => '6281234567890']);
        Http::fake(['*' => Http::response(['status' => true, 'id' => ['123']])]);
        $this->get(route('mentor.notifications'))->assertOk()->assertDontSee('fake-token')->assertDontSee('6281234567890');
        $this->post(route('mentor.notifications.test'), ['consent' => 1, 'request_id' => Str::uuid()->toString(), 'phone' => '6289999999999'])->assertSessionHas('success');
        Http::assertSent(fn ($request) => $request['target'] === '6281234567890');
        Http::assertSentCount(1);
    }

    public function test_missing_configuration_cannot_send_test_messages(): void
    {
        $mentor = User::factory()->create(['role' => 'mentor']);
        config(['services.fonnte.admin_emails' => [$mentor->email]]);
        Http::fake();
        $this->actingAs($mentor)->post(route('mentor.notifications.test'), ['consent' => 1, 'request_id' => Str::uuid()->toString()])->assertSessionHas('error');
        Http::assertNothingSent();
    }

    public function test_scheduler_endpoint_requires_secret_and_processes_only_once(): void
    {
        $user = $this->user();
        $this->travelTo(now('Asia/Jakarta')->setTime(12, 0));
        $token = str_repeat('a', 40);
        config(['services.notifications.scheduler_token' => $token]);
        $this->postJson('/internal/tasks')->assertForbidden();
        Http::fake(['*' => Http::response(['status' => true, 'id' => ['123']])]);
        app(NotificationService::class)->sendToUser($user, 'Test', 'One message', 'only-once');
        $this->withToken($token)->postJson('/internal/tasks')->assertOk()->assertJson(['processed' => 1]);
        $this->withToken($token)->postJson('/internal/tasks')->assertOk()->assertJson(['processed' => 0]);
        Http::assertSentCount(1);
    }

    public function test_opt_out_and_global_off_prevent_sends(): void
    {
        $user = $this->user();
        Http::fake();
        config(['services.fonnte.enabled' => false]);
        app(NotificationService::class)->sendToUser($user, 'Test', 'Disabled');
        config(['services.fonnte.enabled' => true]);
        $user->update(['whatsapp_enabled' => false]);
        app(NotificationService::class)->sendToUser($user, 'Test', 'Opted out');
        $this->assertDatabaseCount('notification_deliveries', 0);
        Http::assertNothingSent();
    }
}
