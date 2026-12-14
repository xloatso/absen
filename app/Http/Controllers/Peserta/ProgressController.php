<?php

namespace App\Http\Controllers\Peserta;

use App\Http\Controllers\Concerns\ReadsProgressPeriod;
use App\Http\Controllers\Controller;
use App\Services\ProgressReport;
use Illuminate\Http\Request;

class ProgressController extends Controller
{
    use ReadsProgressPeriod;

    public function index(Request $request, ProgressReport $report)
    {
        [$from, $to] = $this->progressPeriod($request);
        $user = $request->user();

        return view('peserta.progress', [
            'summary' => $report->summaries(collect([$user]), $from, $to)->first(),
            'weeks' => $report->weekly($user, $from, $to),
        ]);
    }
}
