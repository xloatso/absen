<?php

namespace Tests\Feature;

use App\Models\LearningMaterial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LearningMaterialTest extends TestCase
{
    use RefreshDatabase;

    private function mentor(): User
    {
        return User::factory()->create(['role' => 'mentor']);
    }

    private function participant(?User $mentor = null): User
    {
        return User::factory()->create(['mentor_id' => ($mentor ?? $this->mentor())->id]);
    }

    private function material(User $mentor, array $attributes = []): LearningMaterial
    {
        return LearningMaterial::create($attributes + [
            'created_by' => $mentor->id,
            'judul' => 'Panduan Git dasar',
            'jenis' => 'link',
            'url' => 'https://contoh.test/git',
            'is_published' => true,
        ]);
    }

    private function storedFiles(): array
    {
        return Storage::disk('local')->allFiles('materi');
    }

    private function pdf(string $name = 'panduan.pdf'): UploadedFile
    {
        return UploadedFile::fake()->create($name, 100, 'application/pdf');
    }

    // ---------------------------------------------------------------- mentor: create

    public function test_mentor_creates_link_material(): void
    {
        $mentor = $this->mentor();

        $this->actingAs($mentor)->post(route('mentor.materials.store'), [
            'jenis' => 'link', 'judul' => 'Dokumentasi Laravel', 'kategori' => 'Referensi', 'deskripsi' => 'Rujukan resmi.',
            'url' => 'https://laravel.com/docs', 'is_published' => 1,
        ])->assertRedirect(route('mentor.materials.index'))->assertSessionHas('success');

        $this->assertDatabaseHas('learning_materials', ['created_by' => $mentor->id, 'judul' => 'Dokumentasi Laravel', 'jenis' => 'link', 'url' => 'https://laravel.com/docs', 'kategori' => 'Referensi', 'is_published' => true, 'file_path' => null]);
    }

    public function test_mentor_creates_file_material_stored_in_the_materials_folder(): void
    {
        $this->actingAs($this->mentor())->post(route('mentor.materials.store'), ['jenis' => 'file', 'judul' => 'Modul 1', 'berkas' => $this->pdf()])->assertSessionHas('success');

        $material = LearningMaterial::firstOrFail();
        $this->assertStringStartsWith('materi/', $material->file_path);
        Storage::disk('local')->assertExists($material->file_path);
        $this->assertFalse($material->is_published);
        $this->assertNull($material->url);
    }

    public function test_mentor_creates_text_material(): void
    {
        $this->actingAs($this->mentor())->post(route('mentor.materials.store'), ['jenis' => 'text', 'judul' => 'Aturan PKL', 'konten' => "Datang tepat waktu.\nPakai seragam."])->assertSessionHas('success');

        $this->assertDatabaseHas('learning_materials', ['judul' => 'Aturan PKL', 'jenis' => 'text', 'konten' => "Datang tepat waktu.\nPakai seragam."]);
    }

    public function test_material_validation_depends_on_type(): void
    {
        $this->actingAs($this->mentor());

        $this->post(route('mentor.materials.store'), ['jenis' => 'link', 'judul' => 'Tanpa tautan'])->assertSessionHasErrors('url');
        $this->post(route('mentor.materials.store'), ['jenis' => 'file', 'judul' => 'Tanpa berkas'])->assertSessionHasErrors('berkas');
        $this->post(route('mentor.materials.store'), ['jenis' => 'text', 'judul' => 'Tanpa isi'])->assertSessionHasErrors('konten');
        $this->post(route('mentor.materials.store'), ['jenis' => 'video', 'judul' => 'Jenis salah'])->assertSessionHasErrors('jenis');
        $this->post(route('mentor.materials.store'), ['jenis' => 'text', 'konten' => 'Isi'])->assertSessionHasErrors('judul');
        $this->post(route('mentor.materials.store'), ['jenis' => 'file', 'judul' => 'Berkas berbahaya', 'berkas' => UploadedFile::fake()->create('shell.php', 10, 'application/x-php')])->assertSessionHasErrors('berkas');
        $this->post(route('mentor.materials.store'), ['jenis' => 'file', 'judul' => 'Berkas besar', 'berkas' => UploadedFile::fake()->create('besar.pdf', 5000, 'application/pdf')])->assertSessionHasErrors('berkas');

        $this->assertDatabaseCount('learning_materials', 0);
        $this->assertSame([], $this->storedFiles());
    }

    public function test_only_http_and_https_links_are_accepted(): void
    {
        $this->actingAs($this->mentor());

        foreach (['javascript:alert(1)', 'data:text/html;base64,PHNjcmlwdD4=', 'ftp://contoh.test/file', 'file:///etc/passwd', 'bukan url', '//contoh.test'] as $url) {
            $this->post(route('mentor.materials.store'), ['jenis' => 'link', 'judul' => 'Tautan berbahaya', 'url' => $url])->assertSessionHasErrors('url');
        }
        $this->post(route('mentor.materials.store'), ['jenis' => 'link', 'judul' => 'Tautan aman', 'url' => 'http://contoh.test/ok'])->assertSessionHas('success');

        $this->assertDatabaseCount('learning_materials', 1);
    }

    public function test_irrelevant_fields_are_not_stored_for_the_chosen_type(): void
    {
        $this->actingAs($this->mentor())->post(route('mentor.materials.store'), [
            'jenis' => 'text', 'judul' => 'Hanya teks', 'konten' => 'Isi teks', 'url' => 'https://contoh.test/abaikan', 'berkas' => $this->pdf(),
        ])->assertSessionHas('success');

        $material = LearningMaterial::firstOrFail();
        $this->assertNull($material->url);
        $this->assertNull($material->file_path);
        $this->assertSame([], $this->storedFiles());
    }

    // ---------------------------------------------------------------- mentor: update / publish / delete

    public function test_mentor_updates_material_and_replaces_the_file(): void
    {
        $mentor = $this->mentor();
        $this->actingAs($mentor)->post(route('mentor.materials.store'), ['jenis' => 'file', 'judul' => 'Modul', 'berkas' => $this->pdf('v1.pdf')]);
        $material = LearningMaterial::firstOrFail();
        $first = $material->file_path;

        $this->get(route('mentor.materials.edit', $material))->assertOk();
        $this->patch(route('mentor.materials.update', $material), ['jenis' => 'file', 'judul' => 'Modul revisi'])->assertSessionHas('success');
        $this->assertSame($first, $material->fresh()->file_path);
        $this->assertSame('Modul revisi', $material->fresh()->judul);

        $this->patch(route('mentor.materials.update', $material), ['jenis' => 'file', 'judul' => 'Modul revisi', 'berkas' => $this->pdf('v2.pdf')])->assertSessionHas('success');
        $second = $material->fresh()->file_path;
        $this->assertNotSame($first, $second);
        Storage::disk('local')->assertMissing($first);
        Storage::disk('local')->assertExists($second);
        $this->assertCount(1, $this->storedFiles());
    }

    public function test_changing_type_away_from_file_deletes_the_stored_file(): void
    {
        $mentor = $this->mentor();
        $this->actingAs($mentor)->post(route('mentor.materials.store'), ['jenis' => 'file', 'judul' => 'Modul', 'berkas' => $this->pdf()]);
        $material = LearningMaterial::firstOrFail();

        $this->patch(route('mentor.materials.update', $material), ['jenis' => 'link', 'judul' => 'Modul', 'url' => 'https://contoh.test/modul'])->assertSessionHas('success');

        $material->refresh();
        $this->assertNull($material->file_path);
        $this->assertSame('link', $material->jenis);
        $this->assertSame([], $this->storedFiles());
    }

    public function test_update_requires_a_file_when_switching_to_file_type(): void
    {
        $mentor = $this->mentor();
        $material = $this->material($mentor);

        $this->actingAs($mentor)->patch(route('mentor.materials.update', $material), ['jenis' => 'file', 'judul' => 'Sekarang berkas'])->assertSessionHasErrors('berkas');

        $this->assertSame('link', $material->fresh()->jenis);
    }

    public function test_mentor_toggles_publication(): void
    {
        $mentor = $this->mentor();
        $material = $this->material($mentor, ['is_published' => false]);
        $this->actingAs($mentor);

        $this->patch(route('mentor.materials.publish', $material))->assertSessionHas('success');
        $this->assertTrue($material->fresh()->is_published);
        $this->patch(route('mentor.materials.publish', $material))->assertSessionHas('success');
        $this->assertFalse($material->fresh()->is_published);
    }

    public function test_mentor_deletes_material_and_its_file(): void
    {
        $mentor = $this->mentor();
        $this->actingAs($mentor)->post(route('mentor.materials.store'), ['jenis' => 'file', 'judul' => 'Modul', 'berkas' => $this->pdf()]);
        $material = LearningMaterial::firstOrFail();

        $this->delete(route('mentor.materials.destroy', $material))->assertRedirect(route('mentor.materials.index'));

        $this->assertModelMissing($material);
        $this->assertSame([], $this->storedFiles());
    }

    public function test_mentor_index_lists_only_own_materials_with_filters(): void
    {
        $mentor = $this->mentor();
        $this->material($mentor, ['judul' => 'Materi Git', 'kategori' => 'Tools']);
        $this->material($mentor, ['judul' => 'Materi Draf', 'kategori' => 'Teori', 'is_published' => false]);
        $this->material($this->mentor(), ['judul' => 'Materi Mentor Lain']);

        $this->actingAs($mentor)->get(route('mentor.materials.index'))->assertOk()
            ->assertSee('Materi Git')->assertSee('Materi Draf')->assertDontSee('Materi Mentor Lain')
            ->assertViewHas('total', 2)->assertViewHas('published', 1);
        $this->get(route('mentor.materials.index', ['status' => 'draf']))->assertSee('Materi Draf')->assertDontSee('Materi Git');
        $this->get(route('mentor.materials.index', ['kategori' => 'Tools']))->assertSee('Materi Git')->assertDontSee('Materi Draf');
        $this->get(route('mentor.materials.index', ['q' => 'draf']))->assertSee('Materi Draf')->assertDontSee('Materi Git');
    }

    // ---------------------------------------------------------------- access control (mentor side)

    public function test_material_management_requires_mentor_role(): void
    {
        $mentor = $this->mentor();
        $participant = $this->participant($mentor);
        $material = $this->material($mentor);

        $this->get(route('mentor.materials.index'))->assertRedirect(route('login'));
        $this->actingAs($participant);
        $this->get(route('mentor.materials.index'))->assertForbidden();
        $this->get(route('mentor.materials.create'))->assertForbidden();
        $this->post(route('mentor.materials.store'), ['jenis' => 'text', 'judul' => 'X', 'konten' => 'Y'])->assertForbidden();
        $this->get(route('mentor.materials.edit', $material))->assertForbidden();
        $this->patch(route('mentor.materials.update', $material), ['jenis' => 'link', 'judul' => 'Dibajak', 'url' => 'https://jahat.test'])->assertForbidden();
        $this->patch(route('mentor.materials.publish', $material))->assertForbidden();
        $this->delete(route('mentor.materials.destroy', $material))->assertForbidden();
        $this->get(route('mentor.materials.file', $material))->assertForbidden();

        $this->assertSame('Panduan Git dasar', $material->fresh()->judul);
        $this->assertTrue($material->fresh()->is_published);
    }

    public function test_mentor_cannot_manage_another_mentors_material(): void
    {
        $owner = $this->mentor();
        $this->actingAs($owner)->post(route('mentor.materials.store'), ['jenis' => 'file', 'judul' => 'Milik pemilik', 'berkas' => $this->pdf(), 'is_published' => 1]);
        $material = LearningMaterial::firstOrFail();

        $this->actingAs($this->mentor());
        $this->get(route('mentor.materials.edit', $material))->assertForbidden();
        $this->patch(route('mentor.materials.update', $material), ['jenis' => 'text', 'judul' => 'Dibajak', 'konten' => 'x'])->assertForbidden();
        $this->patch(route('mentor.materials.publish', $material))->assertForbidden();
        $this->delete(route('mentor.materials.destroy', $material))->assertForbidden();
        $this->get(route('mentor.materials.file', $material))->assertForbidden();

        $this->assertSame('Milik pemilik', $material->fresh()->judul);
        $this->assertTrue($material->fresh()->is_published);
        $this->assertCount(1, $this->storedFiles());
    }

    // ---------------------------------------------------------------- participant side

    public function test_participant_sees_only_published_materials_of_own_mentor(): void
    {
        $mentor = $this->mentor();
        $participant = $this->participant($mentor);
        $this->material($mentor, ['judul' => 'Materi Terbit', 'kategori' => 'Tools']);
        $this->material($mentor, ['judul' => 'Materi Draf', 'is_published' => false]);
        $this->material($this->mentor(), ['judul' => 'Materi Mentor Lain']);

        $this->actingAs($participant)->get(route('peserta.materials.index'))->assertOk()
            ->assertSee('Materi Terbit')->assertDontSee('Materi Draf')->assertDontSee('Materi Mentor Lain');
        $this->get(route('peserta.materials.index', ['kategori' => 'Teori']))->assertDontSee('Materi Terbit');
        $this->get(route('peserta.materials.index', ['q' => 'terbit']))->assertSee('Materi Terbit');
    }

    public function test_participant_cannot_open_drafts_or_other_mentors_materials(): void
    {
        $mentor = $this->mentor();
        $participant = $this->participant($mentor);
        $draft = $this->material($mentor, ['is_published' => false]);
        $foreign = $this->material($this->mentor());
        $this->actingAs($participant);

        $this->get(route('peserta.materials.show', $draft))->assertForbidden();
        $this->get(route('peserta.materials.show', $foreign))->assertForbidden();
        $this->get(route('peserta.materials.file', $draft))->assertForbidden();
        $this->get(route('peserta.materials.file', $foreign))->assertForbidden();
    }

    public function test_participant_without_a_mentor_sees_nothing(): void
    {
        $mentor = $this->mentor();
        $this->material($mentor, ['judul' => 'Materi Publik']);
        $orphan = User::factory()->create(['mentor_id' => null]);

        $this->actingAs($orphan)->get(route('peserta.materials.index'))->assertOk()->assertDontSee('Materi Publik');
        $this->get(route('peserta.materials.show', LearningMaterial::firstOrFail()))->assertForbidden();
    }

    public function test_materials_routes_require_login_and_participant_role(): void
    {
        $mentor = $this->mentor();
        $material = $this->material($mentor);

        $this->get(route('peserta.materials.index'))->assertRedirect(route('login'));
        $this->get(route('peserta.materials.show', $material))->assertRedirect(route('login'));
        $this->actingAs($mentor)->get(route('peserta.materials.index'))->assertForbidden();
        $this->get(route('peserta.materials.show', $material))->assertForbidden();
        $this->get(route('peserta.materials.file', $material))->assertForbidden();
    }

    public function test_participant_reads_each_material_type(): void
    {
        $mentor = $this->mentor();
        $participant = $this->participant($mentor);
        $link = $this->material($mentor, ['judul' => 'Tautan belajar', 'url' => 'https://contoh.test/belajar?a=1&b=2']);
        $text = $this->material($mentor, ['judul' => 'Panduan teks', 'jenis' => 'text', 'url' => null, 'konten' => "Langkah satu\nLangkah dua"]);
        $this->actingAs($participant);

        $this->get(route('peserta.materials.show', $link))->assertOk()->assertSee('Buka tautan')
            ->assertSee('href="https://contoh.test/belajar?a=1&amp;b=2"', false)->assertSee('rel="noopener noreferrer"', false);
        $this->get(route('peserta.materials.show', $text))->assertOk()->assertSee('Langkah satu')->assertSee('Langkah dua');
    }

    public function test_participant_downloads_published_file_but_not_other_types(): void
    {
        $mentor = $this->mentor();
        $participant = $this->participant($mentor);
        $this->actingAs($mentor)->post(route('mentor.materials.store'), ['jenis' => 'file', 'judul' => 'Modul berkas', 'berkas' => $this->pdf(), 'is_published' => 1]);
        $file = LearningMaterial::firstOrFail();
        $link = $this->material($mentor);

        $this->actingAs($participant)->get(route('peserta.materials.file', $file))->assertOk()->assertDownload();
        $this->get(route('peserta.materials.show', $file))->assertOk()->assertSee(route('peserta.materials.file', $file), false);
        $this->get(route('peserta.materials.file', $link))->assertNotFound();
        $this->actingAs($mentor)->get(route('mentor.materials.file', $file))->assertOk()->assertDownload();
        $this->get(route('mentor.materials.file', $link))->assertNotFound();
    }

    public function test_unpublishing_hides_the_file_from_participants(): void
    {
        $mentor = $this->mentor();
        $participant = $this->participant($mentor);
        $this->actingAs($mentor)->post(route('mentor.materials.store'), ['jenis' => 'file', 'judul' => 'Modul', 'berkas' => $this->pdf(), 'is_published' => 1]);
        $file = LearningMaterial::firstOrFail();
        $this->actingAs($participant)->get(route('peserta.materials.file', $file))->assertOk();

        $this->actingAs($mentor)->patch(route('mentor.materials.publish', $file));

        $this->actingAs($participant)->get(route('peserta.materials.file', $file))->assertForbidden();
        $this->get(route('peserta.materials.show', $file))->assertForbidden();
    }

    public function test_material_content_is_escaped(): void
    {
        $mentor = $this->mentor();
        $participant = $this->participant($mentor);
        $text = $this->material($mentor, ['judul' => '<script>alert(1)</script>', 'jenis' => 'text', 'url' => null, 'konten' => '<img src=x onerror=alert(2)>', 'deskripsi' => '<b>tebal</b>']);

        $this->actingAs($participant)->get(route('peserta.materials.show', $text))->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)->assertDontSee('<img src=x', false)->assertDontSee('<b>tebal</b>', false)->assertSee('&lt;script&gt;', false);
        $this->get(route('peserta.materials.index'))->assertDontSee('<script>alert(1)</script>', false);
        $this->actingAs($mentor)->get(route('mentor.materials.index'))->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_dashboards_link_to_materials(): void
    {
        $mentor = $this->mentor();
        $participant = $this->participant($mentor);
        $this->material($mentor, ['judul' => 'Materi Dashboard']);
        $this->material($mentor, ['judul' => 'Materi Draf Dashboard', 'is_published' => false]);

        $this->actingAs($participant)->get(route('peserta.dashboard'))->assertOk()->assertSee('Materi Dashboard')->assertDontSee('Materi Draf Dashboard')->assertViewHas('materialTotal', 1);
        $this->actingAs($mentor)->get(route('mentor.dashboard'))->assertOk()->assertViewHas('materialTotal', 2)->assertViewHas('materialPublished', 1);
    }
}
