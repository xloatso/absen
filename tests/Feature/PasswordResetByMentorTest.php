<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordResetByMentorTest extends TestCase
{
    use RefreshDatabase;

    private function participant(): User
    {
        return User::factory()->create(['mentor_id' => User::factory()->create(['role' => 'mentor'])->id]);
    }

    public function test_login_page_explains_how_to_recover_access(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('Lupa kata sandi?')->assertSee('Hubungi mentor pembimbing');
    }

    public function test_mentor_resets_own_participant_password(): void
    {
        $user = $this->participant();
        $oldHash = $user->password;

        $response = $this->actingAs($user->mentor)->patch(route('mentor.peserta.password', $user), ['confirm' => 1]);

        $response->assertSessionHas('success')->assertSessionHas('temp_password');
        $temporary = session('temp_password');
        $user->refresh();
        $this->assertGreaterThanOrEqual(12, strlen($temporary));
        $this->assertNotSame($oldHash, $user->password);
        $this->assertTrue(Hash::check($temporary, $user->password));
        $this->assertTrue($user->must_change_password);
        $this->assertNull($user->remember_token);
    }

    public function test_temporary_password_is_shown_once_on_the_participant_page(): void
    {
        $user = $this->participant();
        $this->actingAs($user->mentor)->patch(route('mentor.peserta.password', $user), ['confirm' => 1]);
        $temporary = session('temp_password');

        $this->get(route('mentor.peserta.show', $user))->assertOk()->assertSee($temporary);
        $this->get(route('mentor.peserta.show', $user))->assertOk()->assertDontSee($temporary);
    }

    public function test_reset_removes_active_sessions_of_the_participant(): void
    {
        config(['session.driver' => 'database']);
        $user = $this->participant();
        DB::table('sessions')->insert(['id' => 'participant-session', 'user_id' => $user->id, 'payload' => 'x', 'last_activity' => time()]);
        DB::table('sessions')->insert(['id' => 'other-session', 'user_id' => $user->mentor->id, 'payload' => 'x', 'last_activity' => time()]);

        $this->actingAs($user->mentor)->patch(route('mentor.peserta.password', $user), ['confirm' => 1])->assertSessionHas('success');

        $this->assertDatabaseMissing('sessions', ['id' => 'participant-session']);
        $this->assertDatabaseHas('sessions', ['id' => 'other-session']);
    }

    public function test_reset_requires_confirmation(): void
    {
        $user = $this->participant();
        $hash = $user->password;

        $this->actingAs($user->mentor)->patch(route('mentor.peserta.password', $user))->assertSessionHasErrors('confirm');

        $this->assertSame($hash, $user->fresh()->password);
        $this->assertFalse($user->fresh()->must_change_password);
    }

    public function test_reset_is_limited_to_the_mentors_own_participants(): void
    {
        $user = $this->participant();
        $hash = $user->password;

        $this->actingAs($this->participant()->mentor)->patch(route('mentor.peserta.password', $user), ['confirm' => 1])->assertForbidden();
        $this->actingAs($user)->patch(route('mentor.peserta.password', $user), ['confirm' => 1])->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'mentor']))->patch(route('mentor.peserta.password', $user->mentor), ['confirm' => 1])->assertForbidden();

        $this->assertSame($hash, $user->fresh()->password);
        $this->assertFalse($user->fresh()->must_change_password);
    }

    public function test_reset_is_not_available_to_guests(): void
    {
        $user = $this->participant();

        $this->patch(route('mentor.peserta.password', $user), ['confirm' => 1])->assertRedirect(route('login'));
    }

    public function test_participant_must_change_the_temporary_password_before_anything_else(): void
    {
        $user = $this->participant();
        $this->actingAs($user->mentor)->patch(route('mentor.peserta.password', $user), ['confirm' => 1]);
        $temporary = session('temp_password');
        auth()->logout();

        $this->post('/login', ['email' => $user->email, 'password' => $temporary])->assertRedirect(route('peserta.dashboard'));
        foreach (['peserta.dashboard', 'peserta.attendance', 'peserta.daily-logs'] as $name) {
            $this->get(route($name))->assertRedirect(route('profile.edit'));
        }
        $this->post(route('peserta.clock-in'), ['foto' => $this->photo(), 'gps' => ['latitude' => -6.2, 'longitude' => 106.8, 'accuracy' => 12]])->assertRedirect(route('profile.edit'));
        $this->assertDatabaseCount('attendances', 0);
        $this->get(route('profile.edit'))->assertOk()->assertSee('direset oleh mentor');

        $new = 'Kata-sandi-baru-1234';
        $this->put(route('profile.password'), ['current_password' => $temporary, 'password' => $new, 'password_confirmation' => $new])->assertSessionHas('success');

        $this->assertFalse($user->fresh()->must_change_password);
        $this->get(route('peserta.dashboard'))->assertOk();
    }

    public function test_participant_can_still_log_out_while_password_change_is_required(): void
    {
        $user = $this->participant();
        $user->forceFill(['must_change_password' => true])->save();

        $this->actingAs($user)->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_must_change_password_cannot_be_mass_assigned(): void
    {
        $user = $this->participant();
        $this->actingAs($user)->patch(route('profile.update'), ['name' => $user->name, 'email' => $user->email, 'must_change_password' => 1, 'whatsapp_enabled' => 0])->assertSessionHas('success');

        $this->assertFalse($user->fresh()->must_change_password);
    }

    public function test_new_participant_password_follows_the_twelve_character_rule(): void
    {
        $mentor = User::factory()->create(['role' => 'mentor']);
        $base = ['name' => 'Peserta Baru', 'email' => 'baru@example.com', 'phone' => '081234567890'];

        $this->actingAs($mentor)->post(route('mentor.peserta.store'), $base + ['password' => 'pendek12345'])->assertSessionHasErrors('password');
        $this->assertDatabaseMissing('users', ['email' => 'baru@example.com']);

        $this->post(route('mentor.peserta.store'), $base + ['password' => 'cukup-panjang-12'])->assertSessionHas('success');
        $this->assertDatabaseHas('users', ['email' => 'baru@example.com', 'mentor_id' => $mentor->id]);
    }
}
