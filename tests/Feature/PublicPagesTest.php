<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_guide_and_privacy_are_public(): void
    {
        $this->get(route('guide'))->assertOk()->assertSee('Panduan penggunaan')->assertSee('Untuk peserta PKL')->assertSee('Untuk mentor pembimbing')->assertSee('Lupa kata sandi');
        $this->get(route('privacy'))->assertOk()->assertSee('Kebijakan privasi')->assertSee('Foto kehadiran')->assertSee('Notifikasi WhatsApp')->assertSee('Terakhir diperbarui');
        $this->assertGuest();
    }

    public function test_public_pages_have_meta_description_and_navigation(): void
    {
        foreach (['guide', 'privacy'] as $name) {
            $this->get(route($name))->assertOk()
                ->assertSee('<meta name="description" content="', false)
                ->assertSee(route('guide'), false)->assertSee(route('privacy'), false)->assertSee(route('login'), false)
                ->assertSee('<html lang="id">', false);
        }
    }

    public function test_public_pages_are_reachable_from_the_login_page(): void
    {
        $this->get(route('login'))->assertOk()->assertSee(route('guide'), false)->assertSee(route('privacy'), false)->assertSee('Panduan penggunaan')->assertSee('Kebijakan privasi');
    }

    public function test_login_page_keeps_split_layout_and_gains_meta_and_placeholder(): void
    {
        $this->get(route('login'))->assertOk()
            ->assertSee('class="login-page"', false)->assertSee('class="login-aside"', false)->assertSee('class="login-main"', false)
            ->assertSee('<meta name="description" content="', false)
            ->assertSee('placeholder="Masukkan kata sandi"', false)
            ->assertSee('placeholder="nama@sekolah.sch.id"', false)
            ->assertSee('Lupa kata sandi?');
    }

    public function test_public_pages_show_dashboard_link_when_logged_in(): void
    {
        $user = User::factory()->create();

        $this->get(route('guide'))->assertSee('>Masuk<', false);
        $this->actingAs($user)->get(route('privacy'))->assertOk()->assertSee('Ke dashboard');
    }

    public function test_public_pages_stay_reachable_while_password_change_is_pending(): void
    {
        $user = User::factory()->create(['must_change_password' => false]);
        $user->forceFill(['must_change_password' => true])->save();

        $this->actingAs($user)->get(route('guide'))->assertOk();
        $this->get(route('privacy'))->assertOk();
    }

    public function test_public_pages_do_not_leak_private_data_and_send_security_headers(): void
    {
        User::factory()->create(['name' => 'Nama Rahasia Peserta', 'email' => 'rahasia@example.test']);

        $response = $this->get(route('privacy'))->assertOk()->assertDontSee('Nama Rahasia Peserta')->assertDontSee('rahasia@example.test');
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        $this->assertSame('DENY', $response->headers->get('X-Frame-Options'));
    }

    public function test_app_footer_links_to_public_pages(): void
    {
        $user = User::factory()->create(['mentor_id' => User::factory()->create(['role' => 'mentor'])->id]);

        $this->actingAs($user)->get(route('peserta.dashboard'))->assertSee(route('guide'), false)->assertSee(route('privacy'), false);
    }

    public function test_unsupported_methods_on_public_pages_are_rejected(): void
    {
        $this->post(route('guide'))->assertStatus(405);
        $this->post(route('privacy'))->assertStatus(405);
    }
}
