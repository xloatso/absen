<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\DailyLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PklEndToEndFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_pkl_mentor_and_peserta_flow(): void
    {
        $mentor = User::create([
            'name' => 'Mentor DigitalRise',
            'email' => 'mentor@gmail.com',
            'password' => Hash::make('digitalrise27'),
            'role' => 'mentor',
            'phone' => '628889184648',
        ]);

        // 1. Guest redirected to login and login page renders
        $this->get('/')->assertRedirect(route('login'));
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Absensi PKL')
            ->assertSee('Lupa kata sandi?');

        // 2. Login mentor -> redirect to mentor.dashboard
        $this->post('/login', [
            'email' => 'mentor@gmail.com',
            'password' => 'digitalrise27',
        ])->assertRedirect(route('mentor.dashboard'));

        $this->get(route('mentor.monitoring'))
            ->assertOk()
            ->assertSee('Monitoring peserta');

        // 3. Mentor registers a new peserta
        $this->post(route('mentor.peserta.store'), [
            'name' => 'Peserta Uji Coba',
            'email' => 'peserta.uji@gmail.com',
            'password' => 'password12345',
            'phone' => '081234567890',
            'jam_masuk_standar' => '08:00',
            'jam_pulang_standar' => '17:00',
            'toleransi_menit' => 15,
        ])->assertRedirect();

        $peserta = User::where('email', 'peserta.uji@gmail.com')->first();
        $this->assertNotNull($peserta);
        $this->assertSame('6281234567890', $peserta->phone);
        $this->assertSame($mentor->id, $peserta->mentor_id);

        // 4. Logout mentor, login peserta -> redirect to peserta.dashboard
        $this->post(route('logout'))->assertRedirect(route('login'));

        $this->post('/login', [
            'email' => 'peserta.uji@gmail.com',
            'password' => 'password12345',
        ])->assertRedirect(route('peserta.dashboard'));

        $this->get(route('peserta.attendance'))
            ->assertOk()
            ->assertSee('Absensi harian')
            ->assertSee('Clock-In');

        // 5. Peserta Clock-In & Clock-Out
        $this->post(route('peserta.clock-in'), ['foto' => $this->photo(), 'gps' => ['latitude' => -6.2, 'longitude' => 106.8, 'accuracy' => 12]])->assertRedirect();
        $today = Carbon::now('Asia/Jakarta')->toDateString();
        $attendance = Attendance::where('user_id', $peserta->id)->whereDate('tanggal', $today)->first();
        $this->assertNotNull($attendance);
        $this->assertNotNull($attendance->clock_in);
        $this->assertContains($attendance->status, ['tepat_waktu', 'terlambat']);

        $this->post(route('peserta.clock-out'), ['foto' => $this->photo(), 'gps' => ['latitude' => -6.2, 'longitude' => 106.8, 'accuracy' => 12]])->assertRedirect();
        $attendance->refresh();
        $this->assertNotNull($attendance->clock_out);

        // 6. Peserta fills Daily Log
        $this->get(route('peserta.daily-logs'))
            ->assertOk()
            ->assertSee('Batas pengisian 00:00 WIB');

        $this->post(route('peserta.daily-logs.store'), [
            'tanggal' => $today,
            'kegiatan' => 'Mengerjakan integrasi tampilan Blade dan Tailwind untuk sistem absensi PKL.',
            'kendala' => 'Tidak ada kendala.',
        ])->assertRedirect();

        $dailyLog = DailyLog::where('user_id', $peserta->id)->whereDate('tanggal', $today)->first();
        $this->assertNotNull($dailyLog);
        $this->assertSame('submitted', $dailyLog->status_validasi);

        // 7. Peserta submits Leave (Izin) with attachment for a date without clock-in (tomorrow)
        $tomorrow = Carbon::now('Asia/Jakarta')->addDay()->toDateString();
        $file = UploadedFile::fake()->create('surat-izin.pdf', 100, 'application/pdf');
        $this->post(route('peserta.leave'), [
            'tanggal' => $tomorrow,
            'jenis' => 'izin',
            'keterangan' => 'Izin bimbingan kampus besok.',
            'bukti' => $file,
        ])->assertRedirect();

        $leaveAttendance = Attendance::where('user_id', $peserta->id)
            ->whereDate('tanggal', $tomorrow)
            ->first();
        $this->assertNotNull($leaveAttendance);
        $this->assertSame('izin', $leaveAttendance->status);
        $this->assertSame('pending', $leaveAttendance->status_izin);
        $this->assertNotNull($leaveAttendance->bukti_izin_path);
        Storage::disk('local')->assertExists($leaveAttendance->bukti_izin_path);

        // 8. Logout peserta, login mentor, verify attendance & validate daily log
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->post('/login', [
            'email' => 'mentor@gmail.com',
            'password' => 'digitalrise27',
        ])->assertRedirect(route('mentor.dashboard'));

        $this->get(route('mentor.monitoring', ['tanggal' => $tomorrow]))
            ->assertOk()
            ->assertSee('Peserta Uji Coba');
        $this->get(route('mentor.peserta.show', ['user' => $peserta, 'tanggal' => $tomorrow]))->assertOk()->assertSee('Izin bimbingan kampus besok.');

        $this->patch(route('mentor.attendance.verify', $leaveAttendance), [
            'status_verifikasi' => 'disetujui',
            'catatan_mentor' => 'Izin disetujui mentor.',
        ])->assertRedirect();

        $leaveAttendance->refresh();
        $this->assertSame('approved', $leaveAttendance->status_izin);
        $this->assertSame($mentor->id, $leaveAttendance->approved_by);

        $this->patch(route('mentor.daily-logs.validate', $dailyLog), [
            'status_validasi' => 'disetujui',
            'catatan_mentor' => 'Laporan lengkap dan baik.',
        ])->assertRedirect();

        $dailyLog->refresh();
        $this->assertSame('approved', $dailyLog->status_validasi);
        $this->assertSame('Laporan lengkap dan baik.', $dailyLog->catatan_mentor);

        // 9. Test CSV, PDF, and Excel exports
        $this->get(route('mentor.export-csv', ['tanggal' => $today]))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $this->get(route('mentor.export-pdf', ['tanggal' => $today]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->get(route('mentor.export-excel', ['tanggal' => $today]))
            ->assertOk();

        // 10. Mentor deletes peserta
        $this->delete(route('mentor.peserta.destroy', $peserta))
            ->assertRedirect();

        $this->assertDatabaseMissing('users', ['id' => $peserta->id]);
    }
}
