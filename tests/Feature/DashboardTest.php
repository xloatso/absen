<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\DailyLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private function mentor(): User
    {
        return User::factory()->create(['role' => 'mentor']);
    }

    private function participant(?User $mentor = null, array $attributes = []): User
    {
        return User::factory()->create($attributes + ['mentor_id' => ($mentor ?? $this->mentor())->id]);
    }

    public function test_dashboards_are_role_protected(): void
    {
        $user = $this->participant();

        $this->get(route('peserta.dashboard'))->assertRedirect(route('login'));
        $this->get(route('mentor.dashboard'))->assertRedirect(route('login'));
        $this->actingAs($user)->get(route('mentor.dashboard'))->assertForbidden();
        $this->actingAs($user->mentor)->get(route('peserta.dashboard'))->assertForbidden();
    }

    public function test_root_and_login_send_each_role_to_its_own_dashboard(): void
    {
        $user = $this->participant();

        $this->actingAs($user)->get('/')->assertRedirect(route('peserta.dashboard'));
        $this->actingAs($user->mentor)->get('/')->assertRedirect(route('mentor.dashboard'));

        auth()->logout();
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect(route('peserta.dashboard'));
        $this->post('/logout');
        $this->post('/login', ['email' => $user->mentor->email, 'password' => 'password'])->assertRedirect(route('mentor.dashboard'));
    }

    public function test_sidebar_shows_dashboard_link_per_role(): void
    {
        $user = $this->participant();

        $this->actingAs($user)->get(route('peserta.dashboard'))->assertOk()->assertSee(route('peserta.attendance'), false)->assertDontSee(route('mentor.monitoring'), false);
        $this->actingAs($user->mentor)->get(route('mentor.dashboard'))->assertOk()->assertSee(route('mentor.monitoring'), false)->assertDontSee(route('peserta.attendance'), false);
    }

    public function test_participant_dashboard_shows_only_own_data(): void
    {
        $mentor = $this->mentor();
        $user = $this->participant($mentor, ['name' => 'Siswa Satu']);
        $other = $this->participant($mentor, ['name' => 'Siswa Dua']);
        $today = now('Asia/Jakarta')->toDateString();
        Attendance::create(['user_id' => $user->id, 'tanggal' => $today, 'clock_in' => '07:55:00', 'status' => 'tepat_waktu']);
        Attendance::create(['user_id' => $user->id, 'tanggal' => now('Asia/Jakarta')->subDay()->toDateString(), 'clock_in' => '08:30:00', 'status' => 'terlambat']);
        Attendance::create(['user_id' => $other->id, 'tanggal' => $today, 'clock_in' => '06:00:00', 'status' => 'tepat_waktu']);
        DailyLog::create(['user_id' => $user->id, 'tanggal' => $today, 'kegiatan' => 'Mengerjakan modul absensi hari ini', 'status_validasi' => 'revision', 'catatan_mentor' => 'Tambahkan detail pekerjaan', 'reviewed_by' => $mentor->id, 'reviewed_at' => now()]);
        DailyLog::create(['user_id' => $other->id, 'tanggal' => $today, 'kegiatan' => 'Laporan peserta lain', 'status_validasi' => 'approved', 'catatan_mentor' => 'Catatan rahasia peserta lain']);

        $this->actingAs($user)->get(route('peserta.dashboard'))
            ->assertOk()
            ->assertSee('Halo, Siswa Satu')
            ->assertSee('07:55:00')
            ->assertSee('Mengerjakan modul absensi hari ini')
            ->assertSee('Tambahkan detail pekerjaan')
            ->assertSee($mentor->name)
            ->assertDontSee('06:00:00')
            ->assertDontSee('Catatan rahasia peserta lain')
            ->assertViewHas('summary', fn ($s) => $s['tepat_waktu'] === 1 && $s['terlambat'] === 1 && $s['laporan_terisi'] === 1);
    }

    public function test_participant_dashboard_handles_empty_state(): void
    {
        $this->actingAs($this->participant())->get(route('peserta.dashboard'))
            ->assertOk()->assertSee('Laporan belum diisi')->assertSee('Belum ada feedback');
    }

    public function test_mentor_dashboard_summarises_only_own_participants(): void
    {
        $mentor = $this->mentor();
        $present = $this->participant($mentor, ['name' => 'Hadir Tepat']);
        $late = $this->participant($mentor, ['name' => 'Datang Telat']);
        $sick = $this->participant($mentor, ['name' => 'Sedang Sakit']);
        $absent = $this->participant($mentor, ['name' => 'Belum Hadir']);
        $stranger = $this->participant(null, ['name' => 'Peserta Mentor Lain']);
        $today = now('Asia/Jakarta')->toDateString();
        Attendance::create(['user_id' => $present->id, 'tanggal' => $today, 'clock_in' => '07:58:00', 'status' => 'tepat_waktu']);
        Attendance::create(['user_id' => $late->id, 'tanggal' => $today, 'clock_in' => '09:00:00', 'status' => 'terlambat', 'menit_terlambat' => 45]);
        Attendance::create(['user_id' => $sick->id, 'tanggal' => $today, 'status' => 'sakit', 'status_izin' => 'pending']);
        Attendance::create(['user_id' => $stranger->id, 'tanggal' => $today, 'status' => 'izin', 'status_izin' => 'pending']);
        DailyLog::create(['user_id' => $present->id, 'tanggal' => $today, 'kegiatan' => 'Laporan menunggu validasi']);
        DailyLog::create(['user_id' => $stranger->id, 'tanggal' => $today, 'kegiatan' => 'Laporan mentor lain']);
        DailyLog::create(['user_id' => $late->id, 'tanggal' => $today, 'kegiatan' => 'Laporan sudah disetujui', 'status_validasi' => 'approved']);

        $this->actingAs($mentor)->get(route('mentor.dashboard'))
            ->assertOk()
            ->assertViewHas('rekap', fn ($r) => $r === ['total_peserta' => 4, 'hadir' => 1, 'terlambat' => 1, 'izin_sakit' => 1, 'belum_absen' => 1])
            ->assertViewHas('pendingLeavesTotal', 1)
            ->assertViewHas('pendingLogsTotal', 1)
            ->assertSee('Sedang Sakit')
            ->assertSee('Belum Hadir')
            ->assertDontSee('Peserta Mentor Lain');
    }

    public function test_review_links_open_the_participant_page_for_the_right_date(): void
    {
        $mentor = $this->mentor();
        $user = $this->participant($mentor);
        $log = DailyLog::create(['user_id' => $user->id, 'tanggal' => now('Asia/Jakarta')->toDateString(), 'kegiatan' => 'Laporan menunggu validasi']);

        $this->actingAs($mentor)->get(route('mentor.dashboard'))
            ->assertSee(route('mentor.peserta.show', ['user' => $user->id, 'tanggal' => $log->tanggal->toDateString()]), false);
    }

    public function test_validating_a_daily_log_records_reviewer_and_time(): void
    {
        $mentor = $this->mentor();
        $user = $this->participant($mentor);
        $log = DailyLog::create(['user_id' => $user->id, 'tanggal' => now('Asia/Jakarta')->toDateString(), 'kegiatan' => 'Laporan menunggu validasi']);
        $this->travelTo(now('Asia/Jakarta')->setTime(15, 30, 0));

        $this->actingAs($mentor)->patch(route('mentor.daily-logs.validate', $log), ['status_validasi' => 'revision', 'catatan_mentor' => 'Perlu detail'])->assertSessionHas('success');

        $log->refresh();
        $this->assertSame($mentor->id, $log->reviewed_by);
        $this->assertSame('15:30', $log->reviewed_at->timezone('Asia/Jakarta')->format('H:i'));
        $this->actingAs($user)->get(route('peserta.daily-logs'))->assertSee('Perlu detail')->assertSee($mentor->name);
    }

    public function test_resubmitting_a_revised_log_clears_the_previous_review(): void
    {
        $mentor = $this->mentor();
        $user = $this->participant($mentor);
        $today = now('Asia/Jakarta')->toDateString();
        DailyLog::create(['user_id' => $user->id, 'tanggal' => $today, 'kegiatan' => 'Laporan awal yang kurang detail', 'status_validasi' => 'revision', 'catatan_mentor' => 'Perlu detail', 'reviewed_by' => $mentor->id, 'reviewed_at' => now()]);

        $this->actingAs($user)->post(route('peserta.daily-logs.store'), ['tanggal' => $today, 'kegiatan' => 'Laporan diperbaiki dengan detail yang cukup lengkap.'])->assertSessionHas('success');

        $log = DailyLog::firstOrFail();
        $this->assertSame('submitted', $log->status_validasi);
        $this->assertNull($log->reviewed_by);
        $this->assertNull($log->reviewed_at);
        $this->assertNull($log->catatan_mentor);
    }
}
