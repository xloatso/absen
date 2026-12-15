<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\DailyLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SecurityAndWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function participant(): User
    {
        return User::factory()->create(['mentor_id' => User::factory()->create(['role' => 'mentor'])->id]);
    }

    public function test_roles_and_cross_mentor_records_are_protected(): void
    {
        $user = $this->participant();
        $other = $this->participant();
        $att = Attendance::create(['user_id' => $user->id, 'tanggal' => now()->toDateString(), 'status' => 'izin', 'status_izin' => 'pending', 'bukti_izin_path' => 'bukti-izin/test.pdf']);
        $log = DailyLog::create(['user_id' => $user->id, 'tanggal' => now()->toDateString(), 'kegiatan' => 'Laporan kegiatan hari ini']);
        $this->actingAs($other)->get(route('peserta.evidence', $att))->assertForbidden();
        $this->get(route('mentor.monitoring'))->assertForbidden();
        $this->actingAs($other->mentor)->get(route('mentor.peserta.show', $user))->assertForbidden();
        $this->get(route('mentor.evidence', $att))->assertForbidden();
        $this->delete(route('mentor.peserta.destroy', $user))->assertForbidden();
        $this->patch(route('mentor.peserta.update', $user), [])->assertForbidden();
        $this->patch(route('mentor.attendance.verify', $att), ['status_verifikasi' => 'approved'])->assertForbidden();
        $this->patch(route('mentor.daily-logs.validate', $log), ['status_validasi' => 'approved'])->assertForbidden();
        $this->assertDatabaseHas('attendances', ['id' => $att->id, 'status_izin' => 'pending']);
        $this->assertDatabaseHas('users', ['id' => $user->id]);
    }

    public function test_login_is_throttled_and_invalid_role_cannot_login(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'wrong@example.com', 'password' => 'wrong'])->assertSessionHasErrors('email');
        }
        $this->post('/login', ['email' => 'wrong@example.com', 'password' => 'wrong'])->assertStatus(429);
        $unknown = User::factory()->create(['role' => 'unknown']);
        $this->post('/login', ['email' => $unknown->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_duplicate_clock_in_out_leave_protection_and_log_linking(): void
    {
        $this->travelTo(now('Asia/Jakarta')->setTime(8, 16, 1));
        $user = $this->participant();
        $this->actingAs($user)->post(route('peserta.clock-out'), ['foto' => $this->photo(), 'gps' => ['latitude' => -6.2, 'longitude' => 106.8, 'accuracy' => 12]])->assertSessionHas('error');
        $this->post(route('peserta.daily-logs.store'), ['tanggal' => now('Asia/Jakarta')->toDateString(), 'kegiatan' => 'Laporan sebelum clock in untuk menguji relasi.'])->assertSessionHas('success');
        $this->post(route('peserta.clock-in'), ['foto' => $this->photo(), 'gps' => ['latitude' => -6.2, 'longitude' => 106.8, 'accuracy' => 12]])->assertSessionHas('success');
        $att = Attendance::firstOrFail();
        $this->assertSame(2, $att->menit_terlambat);
        $this->assertSame($att->id, DailyLog::first()->attendance_id);
        $this->travel(1)->hours();
        $this->post(route('peserta.clock-in'), ['foto' => $this->photo(), 'gps' => ['latitude' => -6.2, 'longitude' => 106.8, 'accuracy' => 12]])->assertSessionHas('error');
        $this->post(route('peserta.clock-out'), ['foto' => $this->photo(), 'gps' => ['latitude' => -6.2, 'longitude' => 106.8, 'accuracy' => 12]])->assertSessionHas('success');
        $this->post(route('peserta.clock-out'), ['foto' => $this->photo(), 'gps' => ['latitude' => -6.2, 'longitude' => 106.8, 'accuracy' => 12]])->assertSessionHas('error');
        $this->assertSame(60, $att->fresh()->durasi_kerja_menit);
        $this->assertDatabaseCount('attendances', 1);
        $this->post(route('peserta.leave'), ['tanggal' => now('Asia/Jakarta')->toDateString(), 'jenis' => 'izin', 'keterangan' => 'Tidak boleh menimpa kehadiran'])->assertSessionHasErrors('tanggal');
    }

    public function test_pending_and_approved_leave_cannot_be_overwritten(): void
    {
        $user = $this->participant();
        $att = Attendance::create(['user_id' => $user->id, 'tanggal' => now('Asia/Jakarta')->toDateString(), 'status' => 'izin', 'status_izin' => 'pending']);
        $this->actingAs($user)->post(route('peserta.clock-in'), ['foto' => $this->photo(), 'gps' => ['latitude' => -6.2, 'longitude' => 106.8, 'accuracy' => 12]])->assertSessionHas('error');
        $att->update(['status_izin' => 'approved']);
        $this->post(route('peserta.leave'), ['tanggal' => now('Asia/Jakarta')->toDateString(), 'jenis' => 'sakit', 'keterangan' => 'Pengajuan lain'])->assertSessionHasErrors('tanggal');
        $att->update(['status_izin' => 'rejected']);
        $this->post(route('peserta.clock-in'), ['foto' => $this->photo(), 'gps' => ['latitude' => -6.2, 'longitude' => 106.8, 'accuracy' => 12]])->assertSessionHas('success');
        $this->assertNull($att->fresh()->status_izin);
    }

    public function test_approved_log_is_locked_and_xss_is_escaped(): void
    {
        $user = $this->participant();
        $log = DailyLog::create(['user_id' => $user->id, 'tanggal' => now('Asia/Jakarta')->toDateString(), 'kegiatan' => '<script>alert(1)</script>', 'status_validasi' => 'approved']);
        $this->actingAs($user)->post(route('peserta.daily-logs.store'), ['tanggal' => now('Asia/Jakarta')->toDateString(), 'kegiatan' => 'Laporan tidak boleh menimpa'])->assertSessionHas('error');
        $this->get(route('peserta.daily-logs'))->assertOk()->assertDontSee('<script>alert(1)</script>', false)->assertSee('&lt;script&gt;', false);
    }

    public function test_filters_pagination_exports_and_invalid_dates(): void
    {
        $mentor = User::factory()->create(['role' => 'mentor']);
        User::factory()->count(18)->create(['mentor_id' => $mentor->id]);
        $special = User::factory()->create(['mentor_id' => $mentor->id, 'name' => '=SpreadsheetFormula']);
        $other = $this->participant();
        $this->actingAs($mentor)->get(route('mentor.monitoring'))->assertOk()->assertViewHas('pesertaList', fn ($items) => $items->count() === 15 && $items->total() === 19)->assertDontSee($other->email);
        $this->get(route('mentor.monitoring', ['q' => '=SpreadsheetFormula']))->assertViewHas('pesertaList', fn ($items) => $items->total() === 1);
        $csv = $this->get(route('mentor.export-csv'))->assertOk()->streamedContent();
        $this->assertStringContainsString("'=SpreadsheetFormula", $csv);
        $this->assertStringNotContainsString($other->email, $csv);
        $this->get(route('mentor.export-pdf', ['tanggal' => 'bad']))->assertSessionHasErrors('tanggal');
        $this->get(route('mentor.monitoring', ['tanggal' => '']))->assertOk();
        $this->get(route('mentor.export-excel', ['q' => 'no-matching-participant']))->assertOk();
        $this->actingAs($special)->get(route('peserta.attendance', ['to' => '2026-12-31']))->assertOk();
    }

    public function test_profile_update_does_not_allow_role_escalation_and_password_rotates_sessions(): void
    {
        $user = $this->participant();
        $this->actingAs($user)->patch(route('profile.update'), ['name' => 'Nama Baru', 'email' => $user->email, 'phone' => '+62 812-3456-7890', 'whatsapp_enabled' => 1, 'role' => 'mentor', 'mentor_id' => 999])->assertSessionHas('success');
        $this->assertSame('peserta', $user->fresh()->role);
        $this->assertSame('6281234567890', $user->fresh()->phone);
        $this->patch(route('profile.update'), ['name' => 'Nama Baru', 'email' => 'new@example.com', 'whatsapp_enabled' => 0])->assertSessionHasErrors('current_password');
        $this->put(route('profile.password'), ['current_password' => 'password', 'password' => 'New-password-1234', 'password_confirmation' => 'New-password-1234'])->assertSessionHas('success');
        $this->assertTrue(Hash::check('New-password-1234', $user->fresh()->password));
    }

    public function test_student_schedule_update_is_validated(): void
    {
        $user = $this->participant();
        $payload = ['name' => $user->name, 'email' => $user->email, 'phone' => '081234567890', 'jam_masuk_standar' => '09:00', 'jam_pulang_standar' => '08:00', 'toleransi_menit' => 15];
        $this->actingAs($user->mentor)->patch(route('mentor.peserta.update', $user), $payload)->assertSessionHasErrors('jam_pulang_standar');
        $payload['jam_pulang_standar'] = '17:00';
        $this->patch(route('mentor.peserta.update', $user), $payload)->assertSessionHas('success');
        $this->assertSame('09:00:00', $user->fresh()->jam_masuk_standar);
    }

    public function test_mentor_can_reset_only_confirmed_attendance_and_preserve_log(): void
    {
        $user = $this->participant();
        $date = now('Asia/Jakarta')->toDateString();
        $att = Attendance::create(['user_id' => $user->id, 'tanggal' => $date, 'clock_in' => '08:00:00', 'clock_out' => '16:00:00', 'status' => 'tepat_waktu']);
        $log = DailyLog::create(['user_id' => $user->id, 'attendance_id' => $att->id, 'tanggal' => $date, 'kegiatan' => 'Laporan tetap ada']);
        $leave = Attendance::create(['user_id' => $user->id, 'tanggal' => now('Asia/Jakarta')->addDay()->toDateString(), 'status' => 'izin', 'status_izin' => 'approved']);
        $url = route('mentor.attendance.reset', $att);
        $data = ['tanggal' => $date, 'confirm' => 1];
        $this->actingAs($this->participant()->mentor)->delete($url, $data)->assertForbidden();
        $this->actingAs($user)->delete($url, $data)->assertForbidden();
        $this->actingAs($user->mentor)->get(route('mentor.peserta.show', $user))->assertSee('Reset absensi');
        $this->delete($url, ['tanggal' => $date])->assertSessionHasErrors('confirm');
        $this->delete($url, ['tanggal' => $leave->tanggal->toDateString(), 'confirm' => 1])->assertSessionHasErrors('tanggal');
        $this->delete(route('mentor.attendance.reset', $leave), ['tanggal' => $leave->tanggal->toDateString(), 'confirm' => 1])->assertSessionHas('error');
        $this->delete($url, $data)->assertSessionHas('success');
        $this->assertModelMissing($att);
        $this->assertModelExists($leave);
        $this->assertNull($log->fresh()->attendance_id);
        $this->actingAs($user)->post(route('peserta.clock-in'), ['foto' => $this->photo(), 'gps' => ['latitude' => -6.2, 'longitude' => 106.8, 'accuracy' => 12]])->assertSessionHas('success');
        $this->assertNotNull($log->fresh()->attendance_id);
    }
}
