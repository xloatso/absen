<?php

namespace Tests\Feature;

use App\Jobs\SendClockInReminderJob;
use App\Jobs\SendDailyLogReminderJob;
use App\Jobs\SendMentorMorningSummaryJob;
use App\Mail\GeneralPklNotificationMail;
use App\Models\Attendance;
use App\Models\User;
use App\Services\NotificationService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class JobsAndScheduleTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        Cache::flush();
        parent::tearDown();
    }

    public function test_clock_in_reminder_job_sends_only_to_unclocked_non_approved_leave_peserta_on_weekdays(): void
    {
        Mail::fake();
        Http::fake(['https://api.fonnte.com/send' => Http::response(['status' => true], 200)]);
        config(['services.fonnte.token' => 'fake-fonnte-token', 'services.fonnte.enabled' => true, 'services.notifications.email_enabled' => true]);

        // Senin 07 Des 2026 pukul 07:45 WIB (15 menit sebelum 08:00)
        Carbon::setTestNow(Carbon::create(2026, 12, 7, 7, 45, 0, 'Asia/Jakarta'));
        $today = '2026-12-07';

        $pesertaBelumAbsen = User::create([
            'name' => 'Belum Absen',
            'email' => 'belum@gmail.com',
            'password' => Hash::make('password123'),
            'role' => 'peserta',
            'whatsapp_enabled' => true,
            'phone' => '6281111111111',
            'jam_masuk_standar' => '08:00:00',
        ]);

        $pesertaSudahClockIn = User::create([
            'name' => 'Sudah Clock In',
            'email' => 'sudah@gmail.com',
            'password' => Hash::make('password123'),
            'role' => 'peserta',
            'whatsapp_enabled' => true,
            'phone' => '6282222222222',
            'jam_masuk_standar' => '08:00:00',
        ]);
        Attendance::create([
            'user_id' => $pesertaSudahClockIn->id,
            'tanggal' => $today,
            'clock_in' => '07:40:00',
            'status' => 'tepat_waktu',
        ]);

        $pesertaIzinApproved = User::create([
            'name' => 'Izin Approved',
            'email' => 'izin@gmail.com',
            'password' => Hash::make('password123'),
            'role' => 'peserta',
            'whatsapp_enabled' => true,
            'phone' => '6283333333333',
            'jam_masuk_standar' => '08:00:00',
        ]);
        Attendance::create([
            'user_id' => $pesertaIzinApproved->id,
            'tanggal' => $today,
            'status' => 'izin',
            'status_izin' => 'approved',
        ]);

        $pesertaJadwalLain = User::create([
            'name' => 'Jadwal Jam 09',
            'email' => 'jam09@gmail.com',
            'password' => Hash::make('password123'),
            'role' => 'peserta',
            'whatsapp_enabled' => true,
            'phone' => '6284444444444',
            'jam_masuk_standar' => '09:00:00',
        ]);

        (new SendClockInReminderJob(15))->handle(app(NotificationService::class));
        app(NotificationService::class)->processPending(20);

        Mail::assertSent(GeneralPklNotificationMail::class, 1);
        Mail::assertSent(GeneralPklNotificationMail::class, fn ($mail) => $mail->hasTo('belum@gmail.com'));
        Mail::assertNotSent(GeneralPklNotificationMail::class, fn ($mail) => $mail->hasTo('sudah@gmail.com'));
        Mail::assertNotSent(GeneralPklNotificationMail::class, fn ($mail) => $mail->hasTo('izin@gmail.com'));
        Mail::assertNotSent(GeneralPklNotificationMail::class, fn ($mail) => $mail->hasTo('jam09@gmail.com'));

        Http::assertSentCount(1);

        // Pemanggilan ulang di menit berikutnya tidak mengirim duplikat pada hari yang sama
        Carbon::setTestNow(Carbon::create(2026, 12, 7, 7, 46, 0, 'Asia/Jakarta'));
        (new SendClockInReminderJob(15))->handle(app(NotificationService::class));
        app(NotificationService::class)->processPending(20);
        Mail::assertSent(GeneralPklNotificationMail::class, 1);

        // Tidak dikirim pada akhir pekan (Sabtu 12 Des 2026)
        Carbon::setTestNow(Carbon::create(2026, 12, 12, 7, 45, 0, 'Asia/Jakarta'));
        (new SendClockInReminderJob(15))->handle(app(NotificationService::class));
        app(NotificationService::class)->processPending(20);
        Mail::assertSent(GeneralPklNotificationMail::class, 1);
    }

    public function test_daily_log_reminder_sends_to_tepat_waktu_and_skips_izin_sakit(): void
    {
        Mail::fake();
        Http::fake(['https://api.fonnte.com/send' => Http::response(['status' => true], 200)]);
        config(['services.fonnte.token' => 'fake-fonnte-token', 'services.fonnte.enabled' => true, 'services.notifications.email_enabled' => true]);

        Carbon::setTestNow(Carbon::create(2026, 12, 7, 23, 50, 0, 'Asia/Jakarta'));
        $today = '2026-12-07';

        $pesertaHadir = User::create([
            'name' => 'Hadir Tepat Waktu',
            'email' => 'hadir@gmail.com',
            'password' => Hash::make('password123'),
            'role' => 'peserta',
            'whatsapp_enabled' => true,
            'phone' => '6285555555555',
        ]);
        Attendance::create([
            'user_id' => $pesertaHadir->id,
            'tanggal' => $today,
            'clock_in' => '07:55:00',
            'status' => 'tepat_waktu',
        ]);

        $pesertaSakit = User::create([
            'name' => 'Sedang Sakit',
            'email' => 'sakit@gmail.com',
            'password' => Hash::make('password123'),
            'role' => 'peserta',
            'whatsapp_enabled' => true,
            'phone' => '6286666666666',
        ]);
        Attendance::create([
            'user_id' => $pesertaSakit->id,
            'tanggal' => $today,
            'status' => 'sakit',
            'status_izin' => 'approved',
        ]);

        (new SendDailyLogReminderJob)->handle(app(NotificationService::class));
        app(NotificationService::class)->processPending(20);

        Mail::assertSent(GeneralPklNotificationMail::class, 1);
        Mail::assertSent(GeneralPklNotificationMail::class, fn ($mail) => $mail->hasTo('hadir@gmail.com'));
        Mail::assertNotSent(GeneralPklNotificationMail::class, fn ($mail) => $mail->hasTo('sakit@gmail.com'));
    }

    public function test_mentor_morning_summary_counts_tepat_waktu_accurately(): void
    {
        Mail::fake();
        Http::fake(['https://api.fonnte.com/send' => Http::response(['status' => true], 200)]);
        config(['services.fonnte.token' => 'fake-fonnte-token', 'services.fonnte.enabled' => true, 'services.notifications.email_enabled' => true]);

        Carbon::setTestNow(Carbon::create(2026, 12, 7, 8, 15, 0, 'Asia/Jakarta'));
        $today = '2026-12-07';

        $mentor = User::create([
            'name' => 'Mentor Uji',
            'email' => 'mentor.uji@gmail.com',
            'password' => Hash::make('password123'),
            'role' => 'mentor',
            'whatsapp_enabled' => true,
            'phone' => '6287777777777',
        ]);

        $p1 = User::create([
            'name' => 'Peserta Tepat Waktu',
            'email' => 'p1@gmail.com',
            'password' => Hash::make('password123'),
            'role' => 'peserta',
            'whatsapp_enabled' => true,
            'mentor_id' => $mentor->id,
        ]);
        Attendance::create([
            'user_id' => $p1->id,
            'tanggal' => $today,
            'clock_in' => '07:50:00',
            'status' => 'tepat_waktu',
        ]);

        $p2 = User::create([
            'name' => 'Peserta Izin',
            'email' => 'p2@gmail.com',
            'password' => Hash::make('password123'),
            'role' => 'peserta',
            'whatsapp_enabled' => true,
            'mentor_id' => $mentor->id,
        ]);
        Attendance::create([
            'user_id' => $p2->id,
            'tanggal' => $today,
            'status' => 'izin',
            'status_izin' => 'approved',
        ]);

        (new SendMentorMorningSummaryJob)->handle(app(NotificationService::class));
        app(NotificationService::class)->processPending(20);

        Mail::assertSent(GeneralPklNotificationMail::class, 1);
        Mail::assertSent(GeneralPklNotificationMail::class, function (GeneralPklNotificationMail $mail) {
            return $mail->hasTo('mentor.uji@gmail.com')
                && str_contains($mail->bodyMessage, '• Hadir         : *1*')
                && str_contains($mail->bodyMessage, '• Izin / Sakit  : *1*');
        });
    }
}
