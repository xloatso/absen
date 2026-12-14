<?php

namespace App\Http\Controllers\Mentor;

use App\Http\Controllers\Concerns\ReadsProgressPeriod;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ProgressReport;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class ProgressController extends Controller
{
    use ReadsProgressPeriod;

    public function index(Request $request, ProgressReport $report)
    {
        [$from, $to] = $this->progressPeriod($request);
        $request->validate(['q' => ['nullable', 'string', 'max:100']]);

        $participants = User::where('role', 'peserta')->where('mentor_id', $request->user()->id)
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%'.mb_strtolower(str_replace(['%', '_', '\\'], '', $request->input('q'))).'%';
                $q->whereRaw('LOWER(name) LIKE ?', [$term]);
            })
            ->orderBy('name')->get(['id', 'name', 'email', 'created_at']);

        $summaries = $report->summaries($participants, $from, $to);
        $perPage = 15;
        $page = max(1, (int) $request->query('page', 1));
        $rows = new LengthAwarePaginator(
            $participants->forPage($page, $perPage)->values(),
            $participants->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('mentor.progress.index', [
            'rows' => $rows,
            'summaries' => $summaries,
            'cohort' => $report->cohort($summaries),
        ]);
    }

    public function show(Request $request, User $user, ProgressReport $report)
    {
        abort_unless($user->role === 'peserta' && $user->mentor_id === $request->user()->id, 403);
        [$from, $to] = $this->progressPeriod($request);

        return view('mentor.progress.show', [
            'participant' => $user,
            'summary' => $report->summaries(collect([$user]), $from, $to)->first(),
            'weeks' => $report->weekly($user, $from, $to),
        ]);
    }
}
