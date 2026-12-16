<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\User;
use App\Services\ReverseGeocoder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AttendancePhotoTest extends TestCase
{
    use RefreshDatabase;

    private function participant(): User
    {
        return User::factory()->create(['mentor_id' => User::factory()->create(['role' => 'mentor'])->id]);
    }

    private function storedPhotos(): array
    {
        return Storage::disk('local')->allFiles('foto-kehadiran');
    }

    public function test_clock_in_stores_private_photo_and_uses_server_time(): void
    {
        $this->travelTo(now('Asia/Jakarta')->setTime(8, 5, 0));
        $user = $this->participant();

        $this->actingAs($user)->post(route('peserta.clock-in'), ['foto' => $this->photo(), 'gps' => ['latitude' => -6.2, 'longitude' => 106.8, 'accuracy' => 12], 'clock_in' => '01:00:00'])->assertSessionHas('success');

        $attendance = Attendance::firstOrFail();
        $this->assertSame('08:05:00', $attendance->clock_in);
        $this->assertSame('tepat_waktu', $attendance->status);
        $this->assertStringStartsWith('foto-kehadiran/', $attendance->foto_clock_in_path);
        $this->assertStringEndsWith('.jpg', $attendance->foto_clock_in_path);
        Storage::disk('local')->assertExists($attendance->foto_clock_in_path);
        $this->assertNull($attendance->foto_clock_out_path);
    }

    public function test_stored_photo_is_reencoded_as_a_clean_jpeg(): void
    {
        $user = $this->participant();
        $this->actingAs($user)->post(route('peserta.clock-in'), ['foto' => $this->photo(), 'gps' => ['latitude' => -6.2, 'longitude' => 106.8, 'accuracy' => 12]])->assertSessionHas('success');

        $contents = Storage::disk('local')->get(Attendance::firstOrFail()->foto_clock_in_path);
        $this->assertStringStartsWith("\xFF\xD8\xFF", $contents);
        $this->assertSame(IMAGETYPE_JPEG, getimagesizefromstring($contents)[2]);
    }

    public function test_clock_in_requires_a_valid_camera_photo(): void
    {
        $user = $this->participant();
        $this->actingAs($user);

        $this->post(route('peserta.clock-in'))->assertSessionHasErrors('foto');
        $this->post(route('peserta.clock-in'), ['foto' => UploadedFile::fake()->image('foto.png', 640, 480)])->assertSessionHasErrors('foto');
        $this->post(route('peserta.clock-in'), ['foto' => UploadedFile::fake()->create('foto.jpg', 10, 'application/pdf')])->assertSessionHasErrors('foto');
        $this->post(route('peserta.clock-in'), ['foto' => UploadedFile::fake()->image('foto.jpg', 640, 480)->size(2048)])->assertSessionHasErrors('foto');
        $this->post(route('peserta.clock-in'), ['foto' => $this->photo(100, 100)])->assertSessionHasErrors('foto');
        $this->post(route('peserta.clock-in'), ['foto' => $this->photo(4000, 3000)])->assertSessionHasErrors('foto');

        $this->assertDatabaseCount('attendances', 0);
        $this->assertSame([], $this->storedPhotos());
    }

    public function test_a_file_that_is_not_really_an_image_is_rejected(): void
    {
        $user = $this->participant();
        $fake = UploadedFile::fake()->createWithContent('foto.jpg', '<?php echo "not an image";');

        $this->actingAs($user)->post(route('peserta.clock-in'), ['foto' => $fake])->assertSessionHasErrors('foto');

        $this->assertDatabaseCount('attendances', 0);
        $this->assertSame([], $this->storedPhotos());
    }

    public function test_duplicate_clock_in_does_not_leave_orphan_photo(): void
    {
        $user = $this->participant();
        $this->actingAs($user)->post(route('peserta.clock-in'), ['foto' => $this->photo(), 'gps' => ['latitude' => -6.2, 'longitude' => 106.8, 'accuracy' => 12]])->assertSessionHas('success');
        $this->post(route('peserta.clock-in'), ['foto' => $this->photo(), 'gps' => ['latitude' => -6.2, 'longitude' => 106.8, 'accuracy' => 12]])->assertSessionHas('error');

        $this->assertCount(1, $this->storedPhotos());
        $this->assertSame(Attendance::firstOrFail()->foto_clock_in_path, $this->storedPhotos()[0]);
    }

    public function test_pending_leave_blocks_clock_in_without_storing_photo(): void
    {
        $user = $this->participant();
        Attendance::create(['user_id' => $user->id, 'tanggal' => now('Asia/Jakarta')->toDateString(), 'status' => 'izin', 'status_izin' => 'pending']);

        $this->actingAs($user)->post(route('peserta.clock-in'), ['foto' => $this->photo(), 'gps' => ['latitude' => -6.2, 'longitude' => 106.8, 'accuracy' => 12]])->assertSessionHas('error');

        $this->assertSame([], $this->storedPhotos());
    }

    public function test_clock_out_requires_photo_and_prior_clock_in(): void
    {
        $user = $this->participant();
        $this->actingAs($user)->post(route('peserta.clock-out'), ['foto' => $this->photo(), 'gps' => ['latitude' => -6.2, 'longitude' => 106.8, 'accuracy' => 12]])->assertSessionHas('error');
        $this->assertSame([], $this->storedPhotos());

        $this->post(route('peserta.clock-in'), ['foto' => $this->photo(), 'gps' => ['latitude' => -6.2, 'longitude' => 106.8, 'accuracy' => 12]])->assertSessionHas('success');
        $this->post(route('peserta.clock-out'))->assertSessionHasErrors('foto');
        $this->assertNull(Attendance::firstOrFail()->clock_out);

        $this->post(route('peserta.clock-out'), ['foto' => $this->photo(), 'gps' => ['latitude' => -6.2, 'longitude' => 106.8, 'accuracy' => 12]])->assertSessionHas('success');
        $attendance = Attendance::firstOrFail();
        $this->assertNotNull($attendance->clock_out);
        $this->assertNotNull($attendance->foto_clock_out_path);
        $this->assertNotSame($attendance->foto_clock_in_path, $attendance->foto_clock_out_path);

        $this->post(route('peserta.clock-out'), ['foto' => $this->photo(), 'gps' => ['latitude' => -6.2, 'longitude' => 106.8, 'accuracy' => 12]])->assertSessionHas('error');
        $this->assertCount(2, $this->storedPhotos());
    }

    public function test_owner_and_own_mentor_can_view_photo_with_private_headers(): void
    {
        $user = $this->participant();
        $this->actingAs($user)->post(route('peserta.clock-in'), ['foto' => $this->photo(), 'gps' => ['latitude' => -6.2, 'longitude' => 106.8, 'accuracy' => 12]]);
        $attendance = Attendance::firstOrFail();

        $own = $this->actingAs($user)->get(route('peserta.photo', [$attendance, 'masuk']))->assertOk();
        $this->assertSame('image/jpeg', $own->headers->get('Content-Type'));
        $this->assertStringContainsString('no-store', $own->headers->get('Cache-Control'));
        $this->assertStringContainsString('inline', $own->headers->get('Content-Disposition'));
        $this->assertSame('nosniff', $own->headers->get('X-Content-Type-Options'));

        $this->actingAs($user->mentor)->get(route('mentor.photo', [$attendance, 'masuk']))->assertOk();
    }

    public function test_photo_access_is_denied_to_other_users_and_roles(): void
    {
        $user = $this->participant();
        $this->actingAs($user)->post(route('peserta.clock-in'), ['foto' => $this->photo(), 'gps' => ['latitude' => -6.2, 'longitude' => 106.8, 'accuracy' => 12]]);
        $attendance = Attendance::firstOrFail();

        $this->actingAs($this->participant())->get(route('peserta.photo', [$attendance, 'masuk']))->assertForbidden();
        $this->actingAs($this->participant()->mentor)->get(route('mentor.photo', [$attendance, 'masuk']))->assertForbidden();
        $this->actingAs($user)->get(route('mentor.photo', [$attendance, 'masuk']))->assertForbidden();
        $this->actingAs($user->mentor)->get(route('peserta.photo', [$attendance, 'masuk']))->assertForbidden();

        auth()->logout();
        $this->get(route('peserta.photo', [$attendance, 'masuk']))->assertRedirect(route('login'));
    }

    public function test_photo_route_rejects_unknown_kind_and_missing_photo(): void
    {
        $user = $this->participant();
        $attendance = Attendance::create(['user_id' => $user->id, 'tanggal' => now('Asia/Jakarta')->toDateString(), 'clock_in' => '08:00:00', 'status' => 'tepat_waktu']);

        $this->actingAs($user)->get('/peserta/absensi/'.$attendance->id.'/foto/lainnya')->assertNotFound();
        $this->get(route('peserta.photo', [$attendance, 'masuk']))->assertNotFound();
        $this->get(route('peserta.photo', [$attendance, 'pulang']))->assertNotFound();
    }

    public function test_history_marks_legacy_attendance_without_photo(): void
    {
        $user = $this->participant();
        Attendance::create(['user_id' => $user->id, 'tanggal' => now('Asia/Jakarta')->subDay()->toDateString(), 'clock_in' => '08:00:00', 'status' => 'tepat_waktu']);

        $this->actingAs($user)->get(route('peserta.attendance'))->assertOk()->assertSee('Tanpa foto');
    }

    public function test_attendance_page_exposes_camera_controls(): void
    {
        $this->actingAs($this->participant())->get(route('peserta.attendance'))
            ->assertOk()->assertSee('data-camera-form', false)->assertSee('name="foto"', false)->assertSee('Ambil foto');
    }

    public function test_mentor_reset_and_participant_deletion_remove_photos(): void
    {
        $user = $this->participant();
        $this->actingAs($user)->post(route('peserta.clock-in'), ['foto' => $this->photo(), 'gps' => ['latitude' => -6.2, 'longitude' => 106.8, 'accuracy' => 12]]);
        $this->post(route('peserta.clock-out'), ['foto' => $this->photo(), 'gps' => ['latitude' => -6.2, 'longitude' => 106.8, 'accuracy' => 12]]);
        $attendance = Attendance::firstOrFail();
        $this->assertCount(2, $this->storedPhotos());

        $this->actingAs($user->mentor)->delete(route('mentor.attendance.reset', $attendance), ['tanggal' => $attendance->tanggal->toDateString(), 'confirm' => 1])->assertSessionHas('success');
        $this->assertSame([], $this->storedPhotos());

        $this->actingAs($user)->post(route('peserta.clock-in'), ['foto' => $this->photo(), 'gps' => ['latitude' => -6.2, 'longitude' => 106.8, 'accuracy' => 12]]);
        $this->assertCount(1, $this->storedPhotos());
        $this->actingAs($user->mentor)->delete(route('mentor.peserta.destroy', $user))->assertRedirect();
        $this->assertSame([], $this->storedPhotos());
    }

    public function test_mentor_detail_shows_photos_for_the_selected_date(): void
    {
        $user = $this->participant();
        $this->actingAs($user)->post(route('peserta.clock-in'), ['foto' => $this->photo(), 'gps' => ['latitude' => -6.2, 'longitude' => 106.8, 'accuracy' => 12]]);
        $attendance = Attendance::firstOrFail();

        $this->actingAs($user->mentor)->get(route('mentor.peserta.show', $user))
            ->assertOk()->assertSee(route('mentor.photo', [$attendance, 'masuk']), false);
    }

    public function test_camera_is_allowed_for_same_origin_only(): void
    {
        $header = $this->actingAs($this->participant())->get(route('peserta.attendance'))->headers->get('Permissions-Policy');

        $this->assertStringContainsString('camera=(self)', $header);
        $this->assertStringContainsString('microphone=()', $header);
        $this->assertStringContainsString('geolocation=(self)', $header);
    }

    public function test_gps_is_validated_and_stamped_below_the_original_frame(): void
    {
        $this->actingAs($this->participant());
        $url = route('peserta.clock-in');
        $this->post($url, ['foto' => $this->photo(), 'gps' => ['latitude' => 91, 'longitude' => 181, 'accuracy' => -1]])->assertSessionHasErrors(['gps.latitude', 'gps.longitude', 'gps.accuracy']);
        $this->post($url, ['foto' => $this->photo(), 'gps' => ['latitude' => -6.2]])->assertSessionHasErrors(['gps.longitude', 'gps.accuracy']);
        $this->assertEmpty($this->storedPhotos());
        $this->post($url, ['foto' => $this->photo(), 'gps' => ['latitude' => -6.2, 'longitude' => 106.8, 'accuracy' => 12]])->assertSessionHas('success');
        $jpeg = Storage::disk('local')->get(Attendance::firstOrFail()->foto_clock_in_path);
        $this->assertSame([640, 582], array_slice(getimagesizefromstring($jpeg), 0, 2));
    }

    public function test_reverse_geocoder_resolves_address_and_stamps_photo_with_graceful_fallback(): void
    {
        config(['services.geocoding.enabled' => true]);

        Http::fake([
            'nominatim.openstreetmap.org/*' => Http::sequence()
                ->push([
                    'address' => [
                        'road' => 'Jalan Jenderal Sudirman',
                        'suburb' => 'Karet Tengsin',
                        'city' => 'Jakarta Pusat',
                        'state' => 'DKI Jakarta',
                    ],
                ], 200)
                ->push([], 500),
        ]);

        $geocoder = app(ReverseGeocoder::class);
        $this->assertSame(
            'Jalan Jenderal Sudirman, Karet Tengsin, Jakarta Pusat',
            $geocoder->address(-6.2, 106.8)
        );
        // Cached on repeat call for the same coordinates.
        $this->assertSame(
            'Jalan Jenderal Sudirman, Karet Tengsin, Jakarta Pusat',
            $geocoder->address(-6.2, 106.8)
        );
        Http::assertSentCount(1);

        // Different coordinates when provider returns 500 still fall back cleanly without failing clock-in.
        $this->actingAs($this->participant());
        $this->post(route('peserta.clock-in'), [
            'foto' => $this->photo(),
            'gps' => ['latitude' => -6.9, 'longitude' => 107.6, 'accuracy' => 12],
        ])->assertSessionHas('success');

        $jpeg = Storage::disk('local')->get(Attendance::firstOrFail()->foto_clock_in_path);
        $this->assertSame([640, 582], array_slice(getimagesizefromstring($jpeg), 0, 2));
    }
}
