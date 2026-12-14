<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TaskManagementTest extends TestCase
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

    private function task(User $participant, array $attributes = []): Task
    {
        return Task::create($attributes + [
            'user_id' => $participant->id,
            'created_by' => $participant->mentor_id,
            'judul' => 'Rancang halaman login',
            'deskripsi' => 'Buat desain halaman login yang rapi.',
            'tenggat' => now('Asia/Jakarta')->addDays(3)->toDateString(),
        ]);
    }

    private function storedFiles(): array
    {
        return Storage::disk('local')->allFiles('tugas');
    }

    // ---------------------------------------------------------------- mentor: create / read / update / delete

    public function test_mentor_creates_one_task_per_selected_participant(): void
    {
        $mentor = $this->mentor();
        $a = $this->participant($mentor);
        $b = $this->participant($mentor);
        $c = $this->participant($mentor);

        $this->actingAs($mentor)->post(route('mentor.tasks.store'), [
            'judul' => 'Laporan minggu pertama',
            'deskripsi' => 'Tulis ringkasan kegiatan.',
            'tenggat' => now('Asia/Jakarta')->addDay()->toDateString(),
            'peserta_ids' => [$a->id, $b->id],
        ])->assertRedirect(route('mentor.tasks.index'))->assertSessionHas('success');

        $this->assertDatabaseCount('tasks', 2);
        $this->assertDatabaseHas('tasks', ['user_id' => $a->id, 'created_by' => $mentor->id, 'judul' => 'Laporan minggu pertama', 'status' => 'todo']);
        $this->assertDatabaseHas('tasks', ['user_id' => $b->id, 'status' => 'todo']);
        $this->assertDatabaseMissing('tasks', ['user_id' => $c->id]);
    }

    public function test_mentor_can_assign_to_all_supervised_participants_only(): void
    {
        $mentor = $this->mentor();
        $own = [$this->participant($mentor), $this->participant($mentor)];
        $stranger = $this->participant();

        $this->actingAs($mentor)->post(route('mentor.tasks.store'), ['judul' => 'Tugas untuk semua', 'semua' => 1])->assertSessionHas('success');

        $this->assertDatabaseCount('tasks', 2);
        $this->assertDatabaseMissing('tasks', ['user_id' => $stranger->id]);
        foreach ($own as $participant) {
            $this->assertDatabaseHas('tasks', ['user_id' => $participant->id]);
        }
    }

    public function test_create_task_validates_input_and_rejects_foreign_participants(): void
    {
        $mentor = $this->mentor();
        $own = $this->participant($mentor);
        $stranger = $this->participant();
        $otherMentor = $this->mentor();
        $this->actingAs($mentor);

        $this->post(route('mentor.tasks.store'), ['peserta_ids' => [$own->id]])->assertSessionHasErrors('judul');
        $this->post(route('mentor.tasks.store'), ['judul' => 'Tanpa penerima'])->assertSessionHasErrors('peserta_ids');
        $this->post(route('mentor.tasks.store'), ['judul' => 'Bukan bimbingan', 'peserta_ids' => [$stranger->id]])->assertSessionHasErrors('peserta_ids.0');
        $this->post(route('mentor.tasks.store'), ['judul' => 'Mentor lain', 'peserta_ids' => [$otherMentor->id]])->assertSessionHasErrors('peserta_ids.0');
        $this->post(route('mentor.tasks.store'), ['judul' => 'Tenggat lampau', 'peserta_ids' => [$own->id], 'tenggat' => now('Asia/Jakarta')->subDay()->toDateString()])->assertSessionHasErrors('tenggat');
        $this->post(route('mentor.tasks.store'), ['judul' => 'Tenggat salah', 'peserta_ids' => [$own->id], 'tenggat' => '31/12/2026'])->assertSessionHasErrors('tenggat');
        $this->post(route('mentor.tasks.store'), ['judul' => str_repeat('a', 256), 'peserta_ids' => [$own->id]])->assertSessionHasErrors('judul');

        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_assign_to_all_without_participants_creates_nothing(): void
    {
        $this->actingAs($this->mentor())->post(route('mentor.tasks.store'), ['judul' => 'Tidak ada penerima', 'semua' => 1])->assertSessionHasErrors('peserta_ids');

        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_mentor_index_lists_only_own_participants_tasks_and_filters(): void
    {
        $mentor = $this->mentor();
        $a = $this->participant($mentor);
        $b = $this->participant($mentor);
        $stranger = $this->participant();
        $this->task($a, ['judul' => 'Tugas Alfa']);
        $this->task($b, ['judul' => 'Tugas Beta', 'status' => 'submitted']);
        $this->task($stranger, ['judul' => 'Tugas Mentor Lain']);

        $this->actingAs($mentor)->get(route('mentor.tasks.index'))
            ->assertOk()->assertSee('Tugas Alfa')->assertSee('Tugas Beta')->assertDontSee('Tugas Mentor Lain')
            ->assertViewHas('tasks', fn ($tasks) => $tasks->total() === 2);

        $this->get(route('mentor.tasks.index', ['status' => 'submitted']))->assertSee('Tugas Beta')->assertDontSee('Tugas Alfa');
        $this->get(route('mentor.tasks.index', ['peserta' => $a->id]))->assertSee('Tugas Alfa')->assertDontSee('Tugas Beta');
        $this->get(route('mentor.tasks.index', ['q' => 'alfa']))->assertSee('Tugas Alfa')->assertDontSee('Tugas Beta');
        $this->get(route('mentor.tasks.index', ['status' => 'bogus']))->assertSessionHasErrors('status');
    }

    public function test_mentor_filtering_by_a_foreign_participant_leaks_nothing(): void
    {
        $mentor = $this->mentor();
        $stranger = $this->participant();
        $this->task($stranger, ['judul' => 'Rahasia mentor lain']);

        $this->actingAs($mentor)->get(route('mentor.tasks.index', ['peserta' => $stranger->id]))->assertOk()->assertDontSee('Rahasia mentor lain');
    }

    public function test_mentor_can_view_update_and_delete_a_task(): void
    {
        $mentor = $this->mentor();
        $participant = $this->participant($mentor);
        $task = $this->task($participant);

        $this->actingAs($mentor)->get(route('mentor.tasks.show', $task))->assertOk()->assertSee('Rancang halaman login');
        $this->get(route('mentor.tasks.edit', $task))->assertOk();
        $this->patch(route('mentor.tasks.update', $task), ['judul' => 'Judul diperbarui', 'deskripsi' => '', 'tenggat' => ''])->assertRedirect(route('mentor.tasks.show', $task));

        $task->refresh();
        $this->assertSame('Judul diperbarui', $task->judul);
        $this->assertNull($task->deskripsi);
        $this->assertNull($task->tenggat);
        $this->patch(route('mentor.tasks.update', $task), ['judul' => ''])->assertSessionHasErrors('judul');

        $this->delete(route('mentor.tasks.destroy', $task))->assertRedirect(route('mentor.tasks.index'));
        $this->assertModelMissing($task);
    }

    public function test_deleting_a_task_removes_its_attachment(): void
    {
        $mentor = $this->mentor();
        $participant = $this->participant($mentor);
        $task = $this->task($participant);
        $this->actingAs($participant)->post(route('peserta.tasks.submit', $task), ['lampiran' => UploadedFile::fake()->create('hasil.pdf', 100, 'application/pdf')]);
        $this->assertCount(1, $this->storedFiles());

        $this->actingAs($mentor)->delete(route('mentor.tasks.destroy', $task))->assertRedirect();

        $this->assertSame([], $this->storedFiles());
    }

    // ---------------------------------------------------------------- access control

    public function test_task_routes_require_login_and_the_right_role(): void
    {
        $mentor = $this->mentor();
        $participant = $this->participant($mentor);
        $task = $this->task($participant);

        $this->get(route('mentor.tasks.index'))->assertRedirect(route('login'));
        $this->get(route('peserta.tasks.index'))->assertRedirect(route('login'));
        $this->post(route('peserta.tasks.submit', $task), ['catatan_pengumpulan' => 'Selesai'])->assertRedirect(route('login'));

        $this->actingAs($participant);
        $this->get(route('mentor.tasks.index'))->assertForbidden();
        $this->get(route('mentor.tasks.create'))->assertForbidden();
        $this->post(route('mentor.tasks.store'), ['judul' => 'Tugas', 'semua' => 1])->assertForbidden();
        $this->get(route('mentor.tasks.show', $task))->assertForbidden();
        $this->patch(route('mentor.tasks.update', $task), ['judul' => 'Ubah'])->assertForbidden();
        $this->patch(route('mentor.tasks.review', $task), ['status' => 'approved'])->assertForbidden();
        $this->delete(route('mentor.tasks.destroy', $task))->assertForbidden();

        $this->actingAs($mentor);
        $this->get(route('peserta.tasks.index'))->assertForbidden();
        $this->get(route('peserta.tasks.show', $task))->assertForbidden();
        $this->patch(route('peserta.tasks.start', $task))->assertForbidden();
        $this->post(route('peserta.tasks.submit', $task), ['catatan_pengumpulan' => 'Selesai'])->assertForbidden();

        $this->assertSame('todo', $task->fresh()->status);
        $this->assertSame('Rancang halaman login', $task->fresh()->judul);
    }

    public function test_another_mentor_cannot_touch_a_task(): void
    {
        $participant = $this->participant();
        $task = $this->task($participant, ['status' => 'submitted', 'lampiran_path' => 'tugas/x.pdf']);
        $intruder = $this->mentor();
        $this->actingAs($intruder);

        $this->get(route('mentor.tasks.show', $task))->assertForbidden();
        $this->get(route('mentor.tasks.edit', $task))->assertForbidden();
        $this->patch(route('mentor.tasks.update', $task), ['judul' => 'Dibajak'])->assertForbidden();
        $this->patch(route('mentor.tasks.review', $task), ['status' => 'approved'])->assertForbidden();
        $this->get(route('mentor.tasks.attachment', $task))->assertForbidden();
        $this->delete(route('mentor.tasks.destroy', $task))->assertForbidden();

        $this->assertModelExists($task);
        $this->assertSame('submitted', $task->fresh()->status);
        $this->assertSame('Rancang halaman login', $task->fresh()->judul);
    }

    public function test_another_participant_cannot_touch_a_task(): void
    {
        $mentor = $this->mentor();
        $owner = $this->participant($mentor);
        $task = $this->task($owner, ['lampiran_path' => 'tugas/x.pdf']);
        $this->actingAs($this->participant($mentor));

        $this->get(route('peserta.tasks.show', $task))->assertForbidden();
        $this->patch(route('peserta.tasks.start', $task))->assertForbidden();
        $this->post(route('peserta.tasks.submit', $task), ['catatan_pengumpulan' => 'Mengaku tugas orang lain'])->assertForbidden();
        $this->get(route('peserta.tasks.attachment', $task))->assertForbidden();

        $this->assertSame('todo', $task->fresh()->status);
        $this->assertNull($task->fresh()->catatan_pengumpulan);
    }

    public function test_participant_with_forced_password_change_is_redirected_from_tasks(): void
    {
        $participant = $this->participant();
        $participant->forceFill(['must_change_password' => true])->save();
        $task = $this->task($participant);

        $this->actingAs($participant)->get(route('peserta.tasks.index'))->assertRedirect(route('profile.edit'));
        $this->get(route('peserta.tasks.show', $task))->assertRedirect(route('profile.edit'));
        $this->post(route('peserta.tasks.submit', $task), ['catatan_pengumpulan' => 'Selesai'])->assertRedirect(route('profile.edit'));
        $this->get(route('peserta.materials.index'))->assertRedirect(route('profile.edit'));

        $this->assertSame('todo', $task->fresh()->status);
    }

    // ---------------------------------------------------------------- participant: status workflow

    public function test_participant_sees_only_own_tasks(): void
    {
        $mentor = $this->mentor();
        $participant = $this->participant($mentor);
        $other = $this->participant($mentor);
        $this->task($participant, ['judul' => 'Tugas Saya']);
        $this->task($other, ['judul' => 'Tugas Teman']);

        $this->actingAs($participant)->get(route('peserta.tasks.index'))->assertOk()->assertSee('Tugas Saya')->assertDontSee('Tugas Teman');
        $this->get(route('peserta.tasks.index', ['status' => 'approved']))->assertDontSee('Tugas Saya');
        $this->get(route('peserta.tasks.index', ['status' => 'bogus']))->assertSessionHasErrors('status');
    }

    public function test_participant_can_mark_task_in_progress_only_from_todo_or_revision(): void
    {
        $participant = $this->participant();
        $this->actingAs($participant);

        $todo = $this->task($participant);
        $this->patch(route('peserta.tasks.start', $todo))->assertSessionHas('success');
        $this->assertSame('in_progress', $todo->fresh()->status);
        $this->patch(route('peserta.tasks.start', $todo))->assertSessionHas('error');

        $revision = $this->task($participant, ['status' => 'revision']);
        $this->patch(route('peserta.tasks.start', $revision))->assertSessionHas('success');
        $this->assertSame('in_progress', $revision->fresh()->status);

        foreach (['submitted', 'approved'] as $status) {
            $locked = $this->task($participant, ['status' => $status]);
            $this->patch(route('peserta.tasks.start', $locked))->assertSessionHas('error');
            $this->assertSame($status, $locked->fresh()->status);
        }
    }

    public function test_participant_submits_with_note_only(): void
    {
        $participant = $this->participant();
        $task = $this->task($participant);
        $this->travelTo(now('Asia/Jakarta')->setTime(10, 15, 0));

        $this->actingAs($participant)->post(route('peserta.tasks.submit', $task), ['catatan_pengumpulan' => 'Hasil ada di https://contoh.test/hasil'])->assertSessionHas('success');

        $task->refresh();
        $this->assertSame('submitted', $task->status);
        $this->assertSame('Hasil ada di https://contoh.test/hasil', $task->catatan_pengumpulan);
        $this->assertNull($task->lampiran_path);
        $this->assertSame('10:15', $task->submitted_at->timezone('Asia/Jakarta')->format('H:i'));
        $this->assertSame([], $this->storedFiles());
    }

    public function test_participant_submits_with_attachment_stored_privately(): void
    {
        $participant = $this->participant();
        $task = $this->task($participant);

        $this->actingAs($participant)->post(route('peserta.tasks.submit', $task), ['lampiran' => UploadedFile::fake()->create('hasil.pdf', 200, 'application/pdf')])->assertSessionHas('success');

        $task->refresh();
        $this->assertSame('submitted', $task->status);
        $this->assertStringStartsWith('tugas/', $task->lampiran_path);
        Storage::disk('local')->assertExists($task->lampiran_path);
    }

    public function test_submission_requires_note_or_file_and_validates_the_file(): void
    {
        $participant = $this->participant();
        $task = $this->task($participant);
        $this->actingAs($participant);

        $this->post(route('peserta.tasks.submit', $task), [])->assertSessionHasErrors(['catatan_pengumpulan', 'lampiran']);
        $this->post(route('peserta.tasks.submit', $task), ['lampiran' => UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload')])->assertSessionHasErrors('lampiran');
        $this->post(route('peserta.tasks.submit', $task), ['lampiran' => UploadedFile::fake()->create('besar.pdf', 5000, 'application/pdf')])->assertSessionHasErrors('lampiran');
        $this->post(route('peserta.tasks.submit', $task), ['lampiran' => UploadedFile::fake()->create('skrip.php', 10, 'application/x-php')])->assertSessionHasErrors('lampiran');
        $this->post(route('peserta.tasks.submit', $task), ['catatan_pengumpulan' => str_repeat('a', 2001)])->assertSessionHasErrors('catatan_pengumpulan');

        $this->assertSame('todo', $task->fresh()->status);
        $this->assertSame([], $this->storedFiles());
    }

    public function test_locked_tasks_reject_submission_and_leave_no_orphan_file(): void
    {
        $participant = $this->participant();
        $this->actingAs($participant);

        foreach (['submitted', 'approved'] as $status) {
            $task = $this->task($participant, ['status' => $status, 'catatan_pengumpulan' => 'Versi pertama']);
            $this->post(route('peserta.tasks.submit', $task), ['catatan_pengumpulan' => 'Diubah', 'lampiran' => UploadedFile::fake()->create('baru.pdf', 50, 'application/pdf')])->assertSessionHas('error');

            $this->assertSame('Versi pertama', $task->fresh()->catatan_pengumpulan);
            $this->assertNull($task->fresh()->lampiran_path);
        }
        $this->assertSame([], $this->storedFiles());
    }

    public function test_resubmitting_after_revision_replaces_the_old_attachment(): void
    {
        $participant = $this->participant();
        $task = $this->task($participant);
        $this->actingAs($participant)->post(route('peserta.tasks.submit', $task), ['lampiran' => UploadedFile::fake()->create('v1.pdf', 50, 'application/pdf')]);
        $first = $task->fresh()->lampiran_path;

        $this->actingAs($participant->mentor)->patch(route('mentor.tasks.review', $task), ['status' => 'revision', 'catatan_mentor' => 'Tambahkan kesimpulan'])->assertSessionHas('success');
        $this->actingAs($participant)->post(route('peserta.tasks.submit', $task), ['catatan_pengumpulan' => 'Sudah diperbaiki', 'lampiran' => UploadedFile::fake()->create('v2.pdf', 50, 'application/pdf')])->assertSessionHas('success');

        $task->refresh();
        $this->assertSame('submitted', $task->status);
        $this->assertNotSame($first, $task->lampiran_path);
        Storage::disk('local')->assertMissing($first);
        Storage::disk('local')->assertExists($task->lampiran_path);
        $this->assertCount(1, $this->storedFiles());
    }

    public function test_resubmitting_with_note_only_keeps_the_existing_attachment(): void
    {
        $participant = $this->participant();
        $task = $this->task($participant);
        $this->actingAs($participant)->post(route('peserta.tasks.submit', $task), ['lampiran' => UploadedFile::fake()->create('v1.pdf', 50, 'application/pdf')]);
        $path = $task->fresh()->lampiran_path;
        $task->update(['status' => 'revision']);

        $this->post(route('peserta.tasks.submit', $task), ['catatan_pengumpulan' => 'Catatan tambahan'])->assertSessionHas('success');

        $this->assertSame($path, $task->fresh()->lampiran_path);
        Storage::disk('local')->assertExists($path);
    }

    // ---------------------------------------------------------------- mentor: review

    public function test_mentor_approves_a_submitted_task_and_records_reviewer(): void
    {
        $mentor = $this->mentor();
        $participant = $this->participant($mentor);
        $task = $this->task($participant, ['status' => 'submitted', 'submitted_at' => now()]);
        $this->travelTo(now('Asia/Jakarta')->setTime(14, 30, 0));

        $this->actingAs($mentor)->patch(route('mentor.tasks.review', $task), ['status' => 'approved', 'catatan_mentor' => 'Kerja bagus'])->assertSessionHas('success');

        $task->refresh();
        $this->assertSame('approved', $task->status);
        $this->assertSame('Kerja bagus', $task->catatan_mentor);
        $this->assertSame($mentor->id, $task->reviewed_by);
        $this->assertSame('14:30', $task->reviewed_at->timezone('Asia/Jakarta')->format('H:i'));
        $this->actingAs($participant)->get(route('peserta.tasks.show', $task))->assertSee('Kerja bagus')->assertSee($mentor->name);
    }

    public function test_revision_requires_a_note_and_returns_the_task_to_the_participant(): void
    {
        $mentor = $this->mentor();
        $task = $this->task($this->participant($mentor), ['status' => 'submitted']);
        $this->actingAs($mentor);

        $this->patch(route('mentor.tasks.review', $task), ['status' => 'revision'])->assertSessionHasErrors('catatan_mentor');
        $this->assertSame('submitted', $task->fresh()->status);

        $this->patch(route('mentor.tasks.review', $task), ['status' => 'revision', 'catatan_mentor' => 'Lengkapi bagian analisis'])->assertSessionHas('success');
        $this->assertSame('revision', $task->fresh()->status);
        $this->assertSame('Lengkapi bagian analisis', $task->fresh()->catatan_mentor);
    }

    public function test_only_submitted_tasks_can_be_reviewed_and_status_is_whitelisted(): void
    {
        $mentor = $this->mentor();
        $participant = $this->participant($mentor);
        $this->actingAs($mentor);

        foreach (['todo', 'in_progress', 'revision', 'approved'] as $status) {
            $task = $this->task($participant, ['status' => $status]);
            $this->patch(route('mentor.tasks.review', $task), ['status' => 'approved'])->assertSessionHas('error');
            $this->assertSame($status, $task->fresh()->status);
            $this->assertNull($task->fresh()->reviewed_by);
        }

        $submitted = $this->task($participant, ['status' => 'submitted']);
        $this->patch(route('mentor.tasks.review', $submitted), ['status' => 'todo'])->assertSessionHasErrors('status');
        $this->patch(route('mentor.tasks.review', $submitted), ['status' => 'approved', 'catatan_mentor' => str_repeat('a', 1001)])->assertSessionHasErrors('catatan_mentor');
        $this->assertSame('submitted', $submitted->fresh()->status);
    }

    // ---------------------------------------------------------------- attachments

    public function test_attachment_download_is_limited_to_owner_and_mentor(): void
    {
        $mentor = $this->mentor();
        $participant = $this->participant($mentor);
        $task = $this->task($participant);
        $this->actingAs($participant)->post(route('peserta.tasks.submit', $task), ['lampiran' => UploadedFile::fake()->create('hasil.pdf', 50, 'application/pdf')]);

        $this->get(route('peserta.tasks.attachment', $task))->assertOk()->assertDownload();
        $this->actingAs($mentor)->get(route('mentor.tasks.attachment', $task))->assertOk()->assertDownload();
        $this->actingAs($this->participant($mentor))->get(route('peserta.tasks.attachment', $task))->assertForbidden();
        $this->actingAs($this->mentor())->get(route('mentor.tasks.attachment', $task))->assertForbidden();
    }

    public function test_attachment_route_returns_not_found_without_a_file(): void
    {
        $mentor = $this->mentor();
        $participant = $this->participant($mentor);
        $task = $this->task($participant);

        $this->actingAs($participant)->get(route('peserta.tasks.attachment', $task))->assertNotFound();
        $this->actingAs($mentor)->get(route('mentor.tasks.attachment', $task))->assertNotFound();
    }

    public function test_deleting_a_participant_removes_task_attachments(): void
    {
        $mentor = $this->mentor();
        $participant = $this->participant($mentor);
        $task = $this->task($participant);
        $this->actingAs($participant)->post(route('peserta.tasks.submit', $task), ['lampiran' => UploadedFile::fake()->create('hasil.pdf', 50, 'application/pdf')]);
        $this->assertCount(1, $this->storedFiles());

        $this->actingAs($mentor)->delete(route('mentor.peserta.destroy', $participant))->assertRedirect();

        $this->assertDatabaseCount('tasks', 0);
        $this->assertSame([], $this->storedFiles());
    }

    // ---------------------------------------------------------------- presentation

    public function test_overdue_flag_applies_to_open_tasks_only(): void
    {
        $participant = $this->participant();
        $past = now('Asia/Jakarta')->subDays(2)->toDateString();

        $this->assertTrue($this->task($participant, ['tenggat' => $past])->isOverdue());
        $this->assertTrue($this->task($participant, ['tenggat' => $past, 'status' => 'revision'])->isOverdue());
        $this->assertFalse($this->task($participant, ['tenggat' => $past, 'status' => 'submitted'])->isOverdue());
        $this->assertFalse($this->task($participant, ['tenggat' => $past, 'status' => 'approved'])->isOverdue());
        $this->assertFalse($this->task($participant, ['tenggat' => now('Asia/Jakarta')->toDateString()])->isOverdue());
        $this->assertFalse($this->task($participant, ['tenggat' => null])->isOverdue());
    }

    public function test_task_text_is_escaped(): void
    {
        $mentor = $this->mentor();
        $participant = $this->participant($mentor);
        $task = $this->task($participant, ['judul' => '<script>alert(1)</script>', 'deskripsi' => '<img src=x onerror=alert(2)>', 'catatan_pengumpulan' => '<b>tebal</b>', 'status' => 'submitted', 'submitted_at' => now()]);

        $this->actingAs($participant)->get(route('peserta.tasks.show', $task))->assertOk()->assertDontSee('<script>alert(1)</script>', false)->assertDontSee('<img src=x', false)->assertSee('&lt;script&gt;', false);
        $this->actingAs($mentor)->get(route('mentor.tasks.show', $task))->assertOk()->assertDontSee('<b>tebal</b>', false)->assertSee('&lt;b&gt;tebal&lt;/b&gt;', false);
        $this->get(route('mentor.tasks.index'))->assertDontSee('<script>alert(1)</script>', false);
    }

    // ---------------------------------------------------------------- dashboards and navigation

    public function test_dashboards_summarise_tasks(): void
    {
        $mentor = $this->mentor();
        $participant = $this->participant($mentor);
        $this->task($participant, ['judul' => 'Tugas aktif satu']);
        $this->task($participant, ['judul' => 'Tugas menunggu nilai', 'status' => 'submitted', 'submitted_at' => now()]);
        $this->task($this->participant(), ['judul' => 'Tugas mentor lain', 'status' => 'submitted']);

        $this->actingAs($participant)->get(route('peserta.dashboard'))->assertOk()
            ->assertSee('Tugas aktif satu')->assertSee(route('peserta.tasks.index'), false)->assertSee(route('peserta.materials.index'), false)
            ->assertViewHas('taskCounts', fn ($c) => ($c['todo'] ?? 0) === 1 && ($c['submitted'] ?? 0) === 1);

        $this->actingAs($mentor)->get(route('mentor.dashboard'))->assertOk()
            ->assertSee('Tugas menunggu nilai')->assertDontSee('Tugas mentor lain')
            ->assertSee(route('mentor.tasks.index'), false)->assertSee(route('mentor.materials.index'), false)
            ->assertViewHas('pendingTasksTotal', 1)->assertViewHas('openTasksTotal', 1);
    }

    public function test_sidebar_links_are_role_specific(): void
    {
        $mentor = $this->mentor();
        $participant = $this->participant($mentor);

        $this->actingAs($participant)->get(route('peserta.dashboard'))->assertSee(route('peserta.tasks.index'), false)->assertDontSee(route('mentor.tasks.index'), false);
        $this->actingAs($mentor)->get(route('mentor.dashboard'))->assertSee(route('mentor.tasks.index'), false)->assertDontSee(route('peserta.tasks.index'), false);
    }
}
