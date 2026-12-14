<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\DailyLog;
use App\Models\Task;
use App\Models\User;
use App\Services\ProgressReport;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProgressTrackingTest extends TestCase
{
    use RefreshDatabase;

    private const TZ = 'Asia/Jakarta';

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function at(int $day, int $hour = 9, int $month = 12): Carbon
    {
        return Carbon::create(2026, $month, $day, $hour, 0, 0, self::TZ);
    }

    private function mentor(): User
    {
        return User::factory()->create(['role' => 'mentor']);
    }

    private function participant(?User $mentor = null, array $attributes = []): User
    {
        return User::factory()->create($attributes + ['mentor_id' => ($mentor ?? $this->mentor())->id]);
    }

    private function attendance(User $user, int $day, string $status, ?string $leaveStatus = null): Attendance
    {
        return Attendance::create(['user_id' => $user->id, 'tanggal' => $this->at($day)->toDateString(), 'status' => $status, 'status_izin' => $leaveStatus, 'clock_in' => in_array($status, ['tepat_waktu', 'terlambat']) ? '08:00:00' : null]);
    }

    private function log(User $user, int $day, string $status = 'submitted'): DailyLog
    {
        return DailyLog::create(['user_id' => $user->id, 'tanggal' => $this->at($day)->toDateString(), 'kegiatan' => 'Kegiatan hari ke-'.$day, 'status_validasi' => $status]);
    }

    /**
     * Participant created Monday 7 Dec 2026, "now" is Friday 11 Dec 2026 12:00 WIB.
     * Mon on time, Tue late, Wed approved leave, Thu pending leave, Fri nothing yet.
     */
    private function scenario(): User
    {
        $this->travelTo($this->at(7));
        $user = $this->participant(null, ['name' => 'Siswa Skenario']);
        $this->attendance($user, 7, 'tepat_waktu');
        $this->attendance($user, 8, 'terlambat');
        $this->attendance($user, 9, 'izin', 'approved');
        $this->attendance($user, 10, 'sakit', 'pending');
        $this->log($user, 7, 'approved');
        $this->log($user, 8, 'revision');
        $this->log($user, 9, 'submitted');
        $this->travelTo($this->at(11, 12));

        return $user;
    }

    private function summaryOf(User $user, ?string $from = null, ?string $to = null): array
    {
        return app(ProgressReport::class)->summaries(collect([$user->fresh()]), $from, $to)->first();
    }

    // ---------------------------------------------------------------- calculation

    public function test_workdays_count_only_monday_to_friday(): void
    {
        $monday = Carbon::parse('2026-12-07')->toImmutable();

        $this->assertSame(5, ProgressReport::workdays($monday, $monday->addDays(6)));
        $this->assertSame(0, ProgressReport::workdays($monday->addDays(5), $monday->addDays(6)));
        $this->assertSame(1, ProgressReport::workdays($monday, $monday));
        $this->assertSame(0, ProgressReport::workdays($monday->addDay(), $monday));
        $this->assertSame(10, ProgressReport::workdays($monday, $monday->addDays(13)));
    }

    public function test_rate_handles_zero_and_caps_at_one_hundred(): void
    {
        $this->assertNull(ProgressReport::rate(3, 0));
        $this->assertSame(0, ProgressReport::rate(0, 5));
        $this->assertSame(67, ProgressReport::rate(2, 3));
        $this->assertSame(100, ProgressReport::rate(7, 5));
    }

    public function test_attendance_figures_exclude_today_until_the_participant_has_a_record(): void
    {
        $a = $this->summaryOf($this->scenario())['attendance'];

        $this->assertSame(4, $a['workdays']);
        $this->assertSame(2, $a['present']);
        $this->assertSame(1, $a['on_time']);
        $this->assertSame(1, $a['late']);
        $this->assertSame(1, $a['leave']);
        $this->assertSame(1, $a['leave_pending']);
        $this->assertSame(1, $a['unexplained']);
        $this->assertSame(50, $a['rate']);
    }

    public function test_today_counts_as_a_workday_once_a_record_exists(): void
    {
        $user = $this->scenario();
        $this->attendance($user, 11, 'tepat_waktu');

        $a = $this->summaryOf($user)['attendance'];

        $this->assertSame(5, $a['workdays']);
        $this->assertSame(3, $a['present']);
        $this->assertSame(60, $a['rate']);
    }

    public function test_explicit_period_limits_every_figure(): void
    {
        $user = $this->scenario();

        $summary = $this->summaryOf($user, '2026-12-08', '2026-12-09');

        $this->assertSame(2, $summary['attendance']['workdays']);
        $this->assertSame(1, $summary['attendance']['present']);
        $this->assertSame(1, $summary['attendance']['leave']);
        $this->assertSame(0, $summary['attendance']['leave_pending']);
        $this->assertSame(50, $summary['attendance']['rate']);
        $this->assertSame(2, $summary['logs']['total']);
        $this->assertSame('2026-12-08', $summary['from']->toDateString());
        $this->assertSame('2026-12-09', $summary['to']->toDateString());
    }

    public function test_future_end_date_is_capped_at_today(): void
    {
        $user = $this->scenario();

        $summary = $this->summaryOf($user, null, '2027-03-01');

        $this->assertSame('2026-12-10', $summary['to']->toDateString());
        $this->assertSame(4, $summary['attendance']['workdays']);
    }

    public function test_participant_without_any_data_has_no_rates(): void
    {
        $this->travelTo($this->at(11, 12));
        $user = $this->participant();

        $summary = $this->summaryOf($user);

        $this->assertSame(0, $summary['attendance']['present']);
        $this->assertSame(0, $summary['tasks']['total']);
        $this->assertNull($summary['tasks']['rate']);
        $this->assertNull($summary['tasks']['on_time_rate']);
        $this->assertSame(0, $summary['logs']['total']);
        $this->assertNull($summary['logs']['rate']);
    }

    public function test_attendance_before_the_account_creation_date_still_extends_the_period(): void
    {
        $this->travelTo($this->at(11, 12));
        $user = $this->participant();
        $this->attendance($user, 8, 'tepat_waktu');

        $summary = $this->summaryOf($user);

        $this->assertSame('2026-12-08', $summary['from']->toDateString());
        $this->assertSame(1, $summary['attendance']['present']);
    }

    public function test_account_created_today_has_an_empty_period_and_no_weekly_rows(): void
    {
        $this->travelTo($this->at(14, 9));
        $user = $this->participant();

        $summary = $this->summaryOf($user);

        $this->assertTrue($summary['from']->greaterThan($summary['to']));
        $this->assertSame(0, $summary['attendance']['workdays']);
        $this->assertNull($summary['attendance']['rate']);
        $this->assertSame([], app(ProgressReport::class)->weekly($user));
        $this->actingAs($user)->get(route('peserta.progress'))->assertOk()
            ->assertSee('Belum ada hari kerja yang berjalan')->assertSee('Belum ada data mingguan');
    }

    public function test_daily_log_figures_split_by_validation_status(): void
    {
        $l = $this->summaryOf($this->scenario())['logs'];

        $this->assertSame(3, $l['total']);
        $this->assertSame(1, $l['approved']);
        $this->assertSame(1, $l['revision']);
        $this->assertSame(1, $l['submitted']);
        $this->assertSame(75, $l['rate']);
    }

    public function test_task_figures_include_completion_and_deadline_punctuality(): void
    {
        $user = $this->scenario();
        $base = ['user_id' => $user->id, 'created_by' => $user->mentor_id];
        Task::create($base + ['judul' => 'Tepat waktu', 'tenggat' => '2026-12-09', 'status' => 'approved', 'submitted_at' => $this->at(9, 23)]);
        Task::create($base + ['judul' => 'Terlambat', 'tenggat' => '2026-12-08', 'status' => 'approved', 'submitted_at' => $this->at(9, 8)]);
        Task::create($base + ['judul' => 'Tanpa tenggat', 'status' => 'submitted', 'submitted_at' => $this->at(10)]);
        Task::create($base + ['judul' => 'Lewat tenggat', 'tenggat' => '2026-12-05', 'status' => 'todo']);
        Task::create($base + ['judul' => 'Masih lama', 'tenggat' => '2026-12-20', 'status' => 'in_progress']);

        $t = $this->summaryOf($user)['tasks'];

        $this->assertSame(5, $t['total']);
        $this->assertSame(2, $t['approved']);
        $this->assertSame(1, $t['submitted']);
        $this->assertSame(2, $t['open']);
        $this->assertSame(1, $t['overdue']);
        $this->assertSame(2, $t['handed_in_with_deadline']);
        $this->assertSame(1, $t['on_time']);
        $this->assertSame(40, $t['rate']);
        $this->assertSame(50, $t['on_time_rate']);
    }

    public function test_submission_on_the_deadline_day_is_on_time_in_wib(): void
    {
        $user = $this->scenario();
        // 23:30 WIB on the deadline is already the next day in UTC, which must not count as late.
        Task::create(['user_id' => $user->id, 'created_by' => $user->mentor_id, 'judul' => 'Batas hari', 'tenggat' => '2026-12-09', 'status' => 'submitted', 'submitted_at' => Carbon::create(2026, 12, 9, 23, 30, 0, self::TZ)->utc()]);

        $this->assertSame(100, $this->summaryOf($user)['tasks']['on_time_rate']);
    }

    public function test_weekly_breakdown_reports_each_week(): void
    {
        $weeks = app(ProgressReport::class)->weekly($this->scenario());

        $this->assertCount(1, $weeks);
        $this->assertSame(4, $weeks[0]['workdays']);
        $this->assertSame(2, $weeks[0]['present']);
        $this->assertSame(1, $weeks[0]['late']);
        $this->assertSame(1, $weeks[0]['leave']);
        $this->assertSame(3, $weeks[0]['logs']);
        $this->assertSame(50, $weeks[0]['rate']);
    }

    public function test_weekly_breakdown_is_limited_to_the_most_recent_weeks(): void
    {
        $this->travelTo($this->at(1, 9, 3));
        $user = $this->participant();
        $this->travelTo($this->at(11, 12));

        $weeks = app(ProgressReport::class)->weekly($user);

        $this->assertCount(12, $weeks);
        $this->assertSame(0, $weeks[11]['present']);
    }

    public function test_cohort_averages_and_attention_flags(): void
    {
        $mentor = $this->mentor();
        $this->travelTo($this->at(7));
        $good = $this->participant($mentor);
        $weak = $this->participant($mentor);
        foreach ([7, 8, 9, 10] as $day) {
            $this->attendance($good, $day, 'tepat_waktu');
        }
        $this->attendance($weak, 7, 'tepat_waktu');
        Task::create(['user_id' => $weak->id, 'created_by' => $mentor->id, 'judul' => 'Tertunggak', 'tenggat' => '2026-12-08']);
        Task::create(['user_id' => $good->id, 'created_by' => $mentor->id, 'judul' => 'Selesai', 'status' => 'approved']);
        $this->travelTo($this->at(11, 12));

        $summaries = app(ProgressReport::class)->summaries(collect([$good->fresh(), $weak->fresh()]));
        $cohort = app(ProgressReport::class)->cohort($summaries);

        $this->assertSame(2, $cohort['participants']);
        $this->assertSame(63, $cohort['attendance_rate']); // 5 of 8 working days
        $this->assertSame(2, $cohort['tasks_total']);
        $this->assertSame(1, $cohort['tasks_approved']);
        $this->assertSame(50, $cohort['tasks_rate']);
        $this->assertSame(1, $cohort['needs_attention']);
    }

    // ---------------------------------------------------------------- participant page

    public function test_participant_sees_own_progress_page(): void
    {
        $user = $this->scenario();
        $other = $this->participant($user->mentor, ['name' => 'Siswa Lain']);
        $this->attendance($other, 8, 'tepat_waktu');

        $this->actingAs($user)->get(route('peserta.progress'))->assertOk()
            ->assertSee('Progres saya')->assertSee('50%')->assertSee('Rincian per minggu')->assertSee('role="meter"', false)
            ->assertDontSee('Siswa Lain')
            ->assertViewHas('summary', fn ($s) => $s['attendance']['present'] === 2 && $s['logs']['total'] === 3);
    }

    public function test_participant_period_filter_is_validated_and_applied(): void
    {
        $user = $this->scenario();
        $this->actingAs($user);

        $this->get(route('peserta.progress', ['dari' => '2026-12-08', 'sampai' => '2026-12-09']))->assertOk()
            ->assertViewHas('summary', fn ($s) => $s['attendance']['workdays'] === 2);
        $this->get(route('peserta.progress', ['dari' => 'kemarin']))->assertSessionHasErrors('dari');
        $this->get(route('peserta.progress', ['sampai' => '31-12-2026']))->assertSessionHasErrors('sampai');
        $this->get(route('peserta.progress', ['dari' => '2026-12-09', 'sampai' => '2026-12-01']))->assertSessionHasErrors('sampai');
        $this->get(route('peserta.progress', ['dari' => '2024-01-01', 'sampai' => '2026-12-01']))->assertSessionHasErrors('sampai');
    }

    public function test_participant_cannot_use_a_query_to_read_someone_elses_progress(): void
    {
        $user = $this->scenario();
        $other = $this->participant($user->mentor, ['name' => 'Data Rahasia']);
        $this->attendance($other, 8, 'tepat_waktu');

        $this->actingAs($user)->get(route('peserta.progress', ['user' => $other->id, 'user_id' => $other->id, 'peserta' => $other->id]))
            ->assertOk()->assertDontSee('Data Rahasia')
            ->assertViewHas('summary', fn ($s) => $s['attendance']['present'] === 2);
    }

    // ---------------------------------------------------------------- mentor pages

    public function test_mentor_overview_lists_only_own_participants_with_their_figures(): void
    {
        $mentor = $this->mentor();
        $this->travelTo($this->at(7));
        $own = $this->participant($mentor, ['name' => 'Peserta Sendiri']);
        $stranger = $this->participant(null, ['name' => 'Peserta Mentor Lain']);
        $this->attendance($own, 7, 'tepat_waktu');
        $this->attendance($stranger, 7, 'tepat_waktu');
        $this->travelTo($this->at(11, 12));

        $this->actingAs($mentor)->get(route('mentor.progress'))->assertOk()
            ->assertSee('Peserta Sendiri')->assertDontSee('Peserta Mentor Lain')
            ->assertViewHas('cohort', fn ($c) => $c['participants'] === 1)
            ->assertViewHas('rows', fn ($rows) => $rows->total() === 1);
    }

    public function test_mentor_overview_search_period_and_pagination(): void
    {
        $mentor = $this->mentor();
        foreach (range(1, 17) as $i) {
            $this->participant($mentor, ['name' => 'Peserta Nomor '.str_pad((string) $i, 2, '0', STR_PAD_LEFT)]);
        }
        $special = $this->participant($mentor, ['name' => 'Budi Santoso']);
        $this->actingAs($mentor);

        $this->get(route('mentor.progress'))->assertViewHas('rows', fn ($rows) => $rows->count() === 15 && $rows->total() === 18);
        $this->get(route('mentor.progress', ['page' => 2]))->assertViewHas('rows', fn ($rows) => $rows->count() === 3);
        $this->get(route('mentor.progress', ['q' => 'budi sant']))->assertViewHas('rows', fn ($rows) => $rows->total() === 1)->assertSee($special->name);
        $this->get(route('mentor.progress', ['q' => '%']))->assertViewHas('rows', fn ($rows) => $rows->total() === 18);
        $this->get(route('mentor.progress', ['dari' => '2026-12-09', 'sampai' => '2026-12-01']))->assertSessionHasErrors('sampai');
    }

    public function test_mentor_overview_flags_participants_needing_attention(): void
    {
        $mentor = $this->mentor();
        $this->travelTo($this->at(7));
        $weak = $this->participant($mentor, ['name' => 'Siswa Tertinggal']);
        $this->attendance($weak, 7, 'tepat_waktu');
        $this->travelTo($this->at(11, 12));

        $this->actingAs($mentor)->get(route('mentor.progress'))->assertSee('Perlu perhatian')->assertViewHas('cohort', fn ($c) => $c['needs_attention'] === 1);
    }

    public function test_mentor_sees_detail_for_own_participant_only(): void
    {
        $user = $this->scenario();
        $mentor = $user->mentor;

        $this->actingAs($mentor)->get(route('mentor.progress.show', $user))->assertOk()
            ->assertSee('Siswa Skenario')->assertSee('Rincian per minggu')->assertSee(route('mentor.peserta.show', $user), false)
            ->assertViewHas('summary', fn ($s) => $s['attendance']['present'] === 2);
        $this->get(route('mentor.progress.show', ['user' => $user, 'dari' => '2026-12-08', 'sampai' => '2026-12-09']))->assertOk()
            ->assertViewHas('summary', fn ($s) => $s['attendance']['workdays'] === 2);
        $this->get(route('mentor.progress.show', ['user' => $user, 'dari' => 'x']))->assertSessionHasErrors('dari');
    }

    public function test_participant_detail_links_to_progress(): void
    {
        $user = $this->participant();

        $this->actingAs($user->mentor)->get(route('mentor.peserta.show', $user))->assertOk()->assertSee(route('mentor.progress.show', $user), false);
    }

    // ---------------------------------------------------------------- access control

    public function test_progress_routes_require_login(): void
    {
        $user = $this->participant();

        $this->get(route('peserta.progress'))->assertRedirect(route('login'));
        $this->get(route('mentor.progress'))->assertRedirect(route('login'));
        $this->get(route('mentor.progress.show', $user))->assertRedirect(route('login'));
    }

    public function test_progress_routes_are_role_separated(): void
    {
        $user = $this->participant();

        $this->actingAs($user);
        $this->get(route('mentor.progress'))->assertForbidden();
        $this->get(route('mentor.progress.show', $user))->assertForbidden();

        $this->actingAs($user->mentor);
        $this->get(route('peserta.progress'))->assertForbidden();
    }

    public function test_another_mentor_cannot_open_a_participants_progress(): void
    {
        $user = $this->participant();
        $intruder = $this->mentor();

        $this->actingAs($intruder)->get(route('mentor.progress.show', $user))->assertForbidden();
        $this->get(route('mentor.progress.show', $user->mentor))->assertForbidden();
        $this->get(route('mentor.progress.show', $intruder))->assertForbidden();
    }

    public function test_forced_password_change_blocks_progress_pages(): void
    {
        $user = $this->participant();
        $user->forceFill(['must_change_password' => true])->save();

        $this->actingAs($user)->get(route('peserta.progress'))->assertRedirect(route('profile.edit'));
    }

    public function test_names_are_escaped_on_progress_pages(): void
    {
        $mentor = $this->mentor();
        $user = $this->participant($mentor, ['name' => '<script>alert(1)</script>']);

        $this->actingAs($mentor)->get(route('mentor.progress'))->assertOk()->assertDontSee('<script>alert(1)</script>', false)->assertSee('&lt;script&gt;', false);
        $this->get(route('mentor.progress.show', $user))->assertOk()->assertDontSee('<script>alert(1)</script>', false);
    }

    // ---------------------------------------------------------------- dashboards and navigation

    public function test_dashboards_link_to_progress(): void
    {
        $user = $this->scenario();

        $this->actingAs($user)->get(route('peserta.dashboard'))->assertOk()
            ->assertSee('Progres PKL')->assertSee(route('peserta.progress'), false)
            ->assertViewHas('progress', fn ($p) => $p['attendance']['rate'] === 50);
        $this->actingAs($user->mentor)->get(route('mentor.dashboard'))->assertOk()
            ->assertSee('Progres peserta')->assertSee(route('mentor.progress'), false)
            ->assertViewHas('progressCohort', fn ($c) => $c['participants'] === 1);
    }

    public function test_sidebar_has_a_role_specific_progress_link(): void
    {
        $user = $this->participant();

        $this->actingAs($user)->get(route('peserta.dashboard'))->assertSee(route('peserta.progress'), false)->assertDontSee(route('mentor.progress'), false);
        $this->actingAs($user->mentor)->get(route('mentor.dashboard'))->assertSee(route('mentor.progress'), false)->assertDontSee(route('peserta.progress'), false);
    }
}
