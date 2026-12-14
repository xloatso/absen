<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\DailyLog;
use App\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Aggregates attendance, daily log and task data into progress figures.
 *
 * Working days are Monday-Friday inside the period. Public holidays are not known to the app,
 * so they count as working days. Today is only counted once the participant has an attendance
 * record for it, so a participant is not penalised before they had a chance to check in.
 */
class ProgressReport
{
    public const TZ = 'Asia/Jakarta';

    public const MAX_RANGE_DAYS = 400;

    private const PRESENT = ['tepat_waktu', 'hadir', 'terlambat'];

    public static function today(): CarbonImmutable
    {
        return CarbonImmutable::now(self::TZ)->startOfDay();
    }

    public static function parse(?string $date): ?CarbonImmutable
    {
        return $date ? CarbonImmutable::createFromFormat('Y-m-d', $date, self::TZ)->startOfDay() : null;
    }

    /**
     * Number of Monday-Friday days between two dates, inclusive.
     */
    public static function workdays(CarbonImmutable $from, CarbonImmutable $to): int
    {
        if ($from->greaterThan($to)) {
            return 0;
        }

        $days = 0;
        for ($day = $from; $day->lessThanOrEqualTo($to); $day = $day->addDay()) {
            if ($day->isWeekday()) {
                $days++;
            }
        }

        return $days;
    }

    public static function rate(int|float $part, int|float $whole): ?int
    {
        return $whole > 0 ? (int) min(100, round($part / $whole * 100)) : null;
    }

    /**
     * Progress figures keyed by participant id.
     *
     * @param  Collection<int, User>  $participants
     */
    public function summaries(Collection $participants, ?string $from = null, ?string $to = null): Collection
    {
        $ids = $participants->pluck('id')->all();
        if ($ids === []) {
            return collect();
        }

        $today = self::today();
        $end = self::parse($to);
        $end = $end === null || $end->greaterThan($today) ? $today : $end;
        $explicitFrom = self::parse($from);

        $inRange = function ($query) use ($end, $explicitFrom) {
            $query->whereDate('tanggal', '<=', $end->toDateString());
            if ($explicitFrom) {
                $query->whereDate('tanggal', '>=', $explicitFrom->toDateString());
            }
        };

        $attendance = Attendance::whereIn('user_id', $ids)->when(true, $inRange)
            ->selectRaw('user_id, status, status_izin, COUNT(*) AS total')
            ->groupBy('user_id', 'status', 'status_izin')->get()->groupBy('user_id');
        $logs = DailyLog::whereIn('user_id', $ids)->when(true, $inRange)
            ->selectRaw('user_id, status_validasi, COUNT(*) AS total')
            ->groupBy('user_id', 'status_validasi')->get()->groupBy('user_id');
        $firstDates = Attendance::whereIn('user_id', $ids)->selectRaw('user_id, MIN(tanggal) AS first_date')->groupBy('user_id')->pluck('first_date', 'user_id');
        $recordedToday = Attendance::whereIn('user_id', $ids)->whereDate('tanggal', $today->toDateString())->pluck('user_id')->flip();
        $tasks = Task::whereIn('user_id', $ids)->get(['user_id', 'status', 'tenggat', 'submitted_at'])->groupBy('user_id');

        return $participants->mapWithKeys(function (User $participant) use ($attendance, $logs, $firstDates, $recordedToday, $tasks, $end, $explicitFrom, $today) {
            [$start, $userEnd] = $this->bounds($participant, $explicitFrom, $end, $today, isset($recordedToday[$participant->id]), $firstDates[$participant->id] ?? null);
            $workdays = self::workdays($start, $userEnd);

            return [$participant->id => [
                'from' => $start,
                'to' => $userEnd,
                'attendance' => $this->attendanceFigures($attendance->get($participant->id, collect()), $workdays),
                'logs' => $this->logFigures($logs->get($participant->id, collect()), $workdays),
                'tasks' => $this->taskFigures($tasks->get($participant->id, collect()), $today),
            ]];
        });
    }

    /**
     * Week-by-week attendance and log figures for one participant (most recent weeks last).
     *
     * @return array<int, array<string, mixed>>
     */
    public function weekly(User $participant, ?string $from = null, ?string $to = null, int $limit = 12): array
    {
        $today = self::today();
        $end = self::parse($to);
        $end = $end === null || $end->greaterThan($today) ? $today : $end;
        $explicitFrom = self::parse($from);

        $first = Attendance::where('user_id', $participant->id)->min('tanggal');
        $recorded = Attendance::where('user_id', $participant->id)->whereDate('tanggal', $today->toDateString())->exists();
        [$start, $userEnd] = $this->bounds($participant, $explicitFrom, $end, $today, $recorded, $first);

        $attendances = Attendance::where('user_id', $participant->id)
            ->whereDate('tanggal', '>=', $start->toDateString())->whereDate('tanggal', '<=', $end->toDateString())
            ->get(['tanggal', 'status', 'status_izin'])
            ->groupBy(fn ($a) => CarbonImmutable::parse($a->tanggal->toDateString(), self::TZ)->startOfWeek()->toDateString());
        $logs = DailyLog::where('user_id', $participant->id)
            ->whereDate('tanggal', '>=', $start->toDateString())->whereDate('tanggal', '<=', $end->toDateString())
            ->get(['tanggal'])
            ->groupBy(fn ($l) => CarbonImmutable::parse($l->tanggal->toDateString(), self::TZ)->startOfWeek()->toDateString());

        $weeks = [];
        for ($monday = $start->startOfWeek(); $monday->lessThanOrEqualTo($end); $monday = $monday->addWeek()) {
            $key = $monday->toDateString();
            $workdays = self::workdays($monday->greaterThan($start) ? $monday : $start, $monday->addDays(4)->lessThan($userEnd) ? $monday->addDays(4) : $userEnd);
            $rows = $attendances->get($key, collect());
            $present = $rows->whereIn('status', self::PRESENT)->count();

            $weeks[] = [
                'label' => $monday->translatedFormat('d M').' - '.$monday->addDays(4)->translatedFormat('d M'),
                'workdays' => $workdays,
                'present' => $present,
                'late' => $rows->where('status', 'terlambat')->count(),
                'leave' => $rows->whereIn('status', ['izin', 'sakit'])->where('status_izin', 'approved')->count(),
                'logs' => $logs->get($key, collect())->count(),
                'rate' => self::rate($present, $workdays),
            ];
        }

        // Weeks without any working day, attendance or log (for example before the first day) add only noise.
        $weeks = array_values(array_filter($weeks, fn ($week) => $week['workdays'] > 0 || $week['present'] > 0 || $week['logs'] > 0 || $week['leave'] > 0));

        return array_slice($weeks, -$limit);
    }

    /**
     * Cohort averages for the mentor overview.
     */
    public function cohort(Collection $summaries): array
    {
        $count = $summaries->count();
        $workdays = $summaries->sum(fn ($s) => $s['attendance']['workdays']);
        $present = $summaries->sum(fn ($s) => $s['attendance']['present']);
        $tasksTotal = $summaries->sum(fn ($s) => $s['tasks']['total']);
        $tasksApproved = $summaries->sum(fn ($s) => $s['tasks']['approved']);

        return [
            'participants' => $count,
            'attendance_rate' => self::rate($present, $workdays),
            'tasks_total' => $tasksTotal,
            'tasks_approved' => $tasksApproved,
            'tasks_rate' => self::rate($tasksApproved, $tasksTotal),
            'needs_attention' => $summaries->filter(fn ($s) => $s['tasks']['overdue'] > 0 || ($s['attendance']['rate'] !== null && $s['attendance']['rate'] < 75))->count(),
        ];
    }

    private function bounds(User $participant, ?CarbonImmutable $explicitFrom, CarbonImmutable $end, CarbonImmutable $today, bool $recordedToday, mixed $firstAttendance): array
    {
        $start = $explicitFrom;

        if ($start === null) {
            $start = CarbonImmutable::instance($participant->created_at)->setTimezone(self::TZ)->startOfDay();
            if ($firstAttendance) {
                $first = CarbonImmutable::parse((string) $firstAttendance, self::TZ)->startOfDay();
                $start = $first->lessThan($start) ? $first : $start;
            }
        }

        $userEnd = $end;
        if ($end->equalTo($today) && ! $recordedToday) {
            $userEnd = $end->subDay();
        }

        return [$start, $userEnd];
    }

    private function attendanceFigures(Collection $rows, int $workdays): array
    {
        $count = fn (callable $filter) => (int) $rows->filter($filter)->sum('total');
        $present = $count(fn ($r) => in_array($r->status, self::PRESENT, true));
        $leave = $count(fn ($r) => in_array($r->status, ['izin', 'sakit'], true) && $r->status_izin === 'approved');

        return [
            'workdays' => $workdays,
            'present' => $present,
            'on_time' => $count(fn ($r) => in_array($r->status, ['tepat_waktu', 'hadir'], true)),
            'late' => $count(fn ($r) => $r->status === 'terlambat'),
            'leave' => $leave,
            'leave_pending' => $count(fn ($r) => in_array($r->status, ['izin', 'sakit'], true) && $r->status_izin === 'pending'),
            'unexplained' => max(0, $workdays - $present - $leave),
            'rate' => self::rate($present, $workdays),
        ];
    }

    private function logFigures(Collection $rows, int $workdays): array
    {
        $count = fn (string $status) => (int) $rows->where('status_validasi', $status)->sum('total');
        $total = (int) $rows->sum('total');

        return [
            'total' => $total,
            'approved' => $count('approved'),
            'submitted' => $count('submitted'),
            'revision' => $count('revision'),
            'rate' => self::rate($total, $workdays),
        ];
    }

    private function taskFigures(Collection $tasks, CarbonImmutable $today): array
    {
        $total = $tasks->count();
        $approved = $tasks->where('status', 'approved')->count();
        $open = $tasks->whereIn('status', Task::OPEN_STATUSES);

        // On-time rate only looks at tasks that have a deadline and were handed in.
        $handedIn = $tasks->filter(fn ($t) => $t->tenggat !== null && $t->submitted_at !== null && in_array($t->status, ['submitted', 'approved'], true));
        $onTime = $handedIn->filter(fn ($t) => CarbonImmutable::instance($t->submitted_at)->setTimezone(self::TZ)->toDateString() <= $t->tenggat->toDateString())->count();

        return [
            'total' => $total,
            'approved' => $approved,
            'submitted' => $tasks->where('status', 'submitted')->count(),
            'open' => $open->count(),
            'overdue' => $open->filter(fn ($t) => $t->tenggat !== null && $t->tenggat->toDateString() < $today->toDateString())->count(),
            'handed_in_with_deadline' => $handedIn->count(),
            'on_time' => $onTime,
            'rate' => self::rate($approved, $total),
            'on_time_rate' => self::rate($onTime, $handedIn->count()),
        ];
    }
}
