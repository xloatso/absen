<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LeaveSubmissionTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function makePeserta(): User
    {
        return User::create([
            'name' => 'Peserta Uji Izin',
            'email' => uniqid('izin_', true) . '@gmail.com',
            'password' => Hash::make('password123'),
            'role' => 'peserta',
            'phone' => '6281234567890',
        ]);
    }

    public function test_leave_is_rejected_with_validation_error_when_date_already_has_clock_in(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 7, 8, 5, 0, 'Asia/Jakarta'));
        $today = '2026-12-07';

        $peserta = $this->makePeserta();
        $attendance = Attendance::create([
            'user_id' => $peserta->id,
            'tanggal' => $today,
            'clock_in' => '07:55:00',
            'status' => 'tepat_waktu',
        ]);

        $response = $this->actingAs($peserta)
            ->post(route('peserta.leave'), [
                'tanggal' => $today,
                'jenis' => 'sakit',
                'keterangan' => 'Mendadak tidak enak badan.',
            ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors('tanggal');

        $attendance->refresh();
        $this->assertSame('tepat_waktu', $attendance->status);
        $this->assertNull($attendance->status_izin);
        $this->assertNull($attendance->keterangan_izin);
    }

    public function test_leave_is_allowed_for_dates_without_clock_in_including_future_dates(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 7, 10, 0, 0, 'Asia/Jakarta'));
        $today = '2026-12-07';
        $futureDate = '2026-12-10';

        $peserta = $this->makePeserta();

        // Hari ini tanpa clock-in
        $this->actingAs($peserta)
            ->post(route('peserta.leave'), [
                'tanggal' => $today,
                'jenis' => 'sakit',
                'keterangan' => 'Demam sejak pagi.',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $todayAtt = Attendance::where('user_id', $peserta->id)
            ->whereDate('tanggal', $today)
            ->first();
        $this->assertNotNull($todayAtt);
        $this->assertSame('sakit', $todayAtt->status);
        $this->assertSame('pending', $todayAtt->status_izin);

        // Tanggal mendatang tanpa clock-in
        $this->actingAs($peserta)
            ->post(route('peserta.leave'), [
                'tanggal' => $futureDate,
                'jenis' => 'izin',
                'keterangan' => 'Mengurus KRS di kampus.',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $futureAtt = Attendance::where('user_id', $peserta->id)
            ->whereDate('tanggal', $futureDate)
            ->first();
        $this->assertNotNull($futureAtt);
        $this->assertSame('izin', $futureAtt->status);
        $this->assertSame('pending', $futureAtt->status_izin);
    }
}
