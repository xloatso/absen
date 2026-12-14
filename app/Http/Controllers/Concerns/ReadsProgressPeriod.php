<?php

namespace App\Http\Controllers\Concerns;

use App\Services\ProgressReport;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

trait ReadsProgressPeriod
{
    /**
     * Validate the optional dari/sampai filter and return it as [from, to] (either may be null).
     *
     * @return array{0: ?string, 1: ?string}
     */
    protected function progressPeriod(Request $request): array
    {
        $request->validate([
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => array_filter(['nullable', 'date_format:Y-m-d', $request->filled('dari') ? 'after_or_equal:dari' : null]),
        ], [
            'sampai.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
        ]);

        $from = $request->input('dari') ?: null;
        $to = $request->input('sampai') ?: null;

        if ($from && $to && ProgressReport::parse($from)->diffInDays(ProgressReport::parse($to)) > ProgressReport::MAX_RANGE_DAYS) {
            throw ValidationException::withMessages(['sampai' => 'Rentang tanggal maksimal '.ProgressReport::MAX_RANGE_DAYS.' hari.']);
        }

        return [$from, $to];
    }
}
