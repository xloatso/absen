<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\DailyLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TimeRulesTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function makePeserta(array $overrides = []): User
    {
        return User::create(array_merge([
            'name' => 'Peserta Uji Waktu',
            'email' => uniqid('peserta_', true).'@gmail.com',
            'password' => Hash::make('password123'),
            'role' => 'peserta',
            'phone' => '6281234567890',
            'jam_masuk_standar' => '08:00:00',
            'jam_pulang_standar' => '17:00:00',
            'toleransi_menit' => 15,
        ], $overrides));
    }

    public function test_clock_in_before_and_at_tolerance_boundary_is_tepat_waktu(): void
    {
        $pesertaBefore = $this->makePeserta();
        Carbon::setTestNow(Carbon::create(2026, 12, 7, 7, 59, 59, 'Asia/Jakarta'));

        $this->actingAs($pesertaBefore)
            ->post(route('peserta.clock-in'), ['foto' => $this->photo(), 'gps' => ['latitude' => -6.2, 'longitude' => 106.8, 'accuracy' => 12]])
            ->assertRedirect();

        $attBefore = Attendance::where('user_id', $pesertaBefore->id)->firstOrFail();
        $this->assertSame('tepat_waktu', $attBefore->status);
        $this->assertSame(0, $attBefore->menit_terlambat);

        // Tepat di batas toleransi (08:00 + 15 menit = 08:15:00 WIB)
        $pesertaBoundary = $this->makePeserta();
        Carbon::setTestNow(Carbon::create(2026, 12, 7, 8, 15, 0, 'Asia/Jakarta'));

        $this->actingAs($pesertaBoundary)
            ->post(route('peserta.clock-in'), ['foto' => $this->photo(), 'gps' => ['latitude' => -6.2, 'longitude' => 106.8, 'accuracy' => 12]])
            ->assertRedirect();

        $attBoundary = Attendance::where('user_id', $pesertaBoundary->id)->firstOrFail();
        $this->assertSame('tepat_waktu', $attBoundary->status);
        $this->assertSame(0, $attBoundary->menit_terlambat);
    }

    public function test_clock_in_after_tolerance_is_terlambat_with_exact_minutes(): void
    {
        $peserta1Min = $this->makePeserta();
        Carbon::setTestNow(Carbon::create(2026, 12, 7, 8, 16, 0, 'Asia/Jakarta'));

        $this->actingAs($peserta1Min)
            ->post(route('peserta.clock-in'), ['foto' => $this->photo(), 'gps' => ['latitude' => -6.2, 'longitude' => 106.8, 'accuracy' => 12]])
            ->assertRedirect();

        $att1Min = Attendance::where('user_id', $peserta1Min->id)->firstOrFail();
        $this->assertSame('terlambat', $att1Min->status);
        $this->assertSame(1, $att1Min->menit_terlambat);

        // Peserta dengan toleransi 0 menit, jam masuk 09:00, clock-in 09:05:00 -> terlambat 5 menit
        $pesertaZeroTol = $this->makePeserta([
            'jam_masuk_standar' => '09:00:00',
            'toleransi_menit' => 0,
        ]);
        Carbon::setTestNow(Carbon::create(2026, 12, 7, 9, 5, 0, 'Asia/Jakarta'));

        $this->actingAs($pesertaZeroTol)
            ->post(route('peserta.clock-in'), ['foto' => $this->photo(), 'gps' => ['latitude' => -6.2, 'longitude' => 106.8, 'accuracy' => 12]])
            ->assertRedirect();

        $attZero = Attendance::where('user_id', $pesertaZeroTol->id)->firstOrFail();
        $this->assertSame('terlambat', $attZero->status);
        $this->assertSame(5, $attZero->menit_terlambat);
    }

    public function test_daily_log_allowed_before_midnight_wib_and_closed_at_00_00_wib(): void
    {
        $peserta = $this->makePeserta();

        // 23:59:59 WIB masih boleh mengisi laporan tanggal 2026-12-07
        Carbon::setTestNow(Carbon::create(2026, 12, 7, 23, 59, 59, 'Asia/Jakarta'));

        $this->actingAs($peserta)
            ->post(route('peserta.daily-logs.store'), [
                'tanggal' => '2026-12-07',
                'kegiatan' => 'Laporan diisi tepat satu detik sebelum pukul 00:00 WIB.',
                'kendala' => null,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('daily_logs', [
            'user_id' => $peserta->id,
            'tanggal' => '2026-12-07 00:00:00',
        ]);

        // Tepat pukul 00:00:00 WIB hari berikutnya -> laporan untuk 2026-12-07 ditolak
        $pesertaLate = $this->makePeserta();
        Carbon::setTestNow(Carbon::create(2026, 12, 8, 0, 0, 0, 'Asia/Jakarta'));

        $this->actingAs($pesertaLate)
            ->post(route('peserta.daily-logs.store'), [
                'tanggal' => '2026-12-07',
                'kegiatan' => 'Mencoba mengisi laporan kemarin setelah lewat pukul 00:00 WIB.',
                'kendala' => null,
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(0, DailyLog::where('user_id', $pesertaLate->id)->count());

        // Pada pukul 00:00:00 WIB tanggal 2026-12-08, mengisi untuk hari 2026-12-08 diperbolehkan
        $this->actingAs($pesertaLate)
            ->post(route('peserta.daily-logs.store'), [
                'tanggal' => '2026-12-08',
                'kegiatan' => 'Mengisi laporan untuk tanggal baru 2026-12-08.',
                'kendala' => null,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(1, DailyLog::where('user_id', $pesertaLate->id)->count());
    }
}
