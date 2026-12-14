@php
$a = $summary['attendance'];
$l = $summary['logs'];
$t = $summary['tasks'];
$pct = fn ($value) => $value === null ? '-' : $value.'%';
@endphp
<form method="GET" action="{{ $filterAction }}" class="toolbar"><div class="field"><label for="dari">Dari tanggal</label><input id="dari" type="date" name="dari" value="{{ request('dari') }}"></div><div class="field"><label for="sampai">Sampai tanggal</label><input id="sampai" type="date" name="sampai" value="{{ request('sampai') }}"></div><button class="secondary"><x-icon name="filter"/>Terapkan</button>@if(request()->hasAny(['dari','sampai']))<a class="button quiet" href="{{ $filterAction }}">Reset</a>@endif</form>
<p class="help" style="margin-bottom:18px">@if($summary['from']->greaterThan($summary['to'])) Belum ada hari kerja yang berjalan pada periode ini.@else Periode {{ $summary['from']->translatedFormat('d M Y') }} - {{ $summary['to']->translatedFormat('d M Y') }}.@endif Hari kerja dihitung Senin-Jumat dan hari libur nasional belum dikecualikan.</p>
<dl class="metrics">
<div class="metric"><dt>Kehadiran</dt><dd>{{ $pct($a['rate']) }}<em>{{ $a['present'] }} dari {{ $a['workdays'] }} hari kerja</em></dd></div>
<div class="metric"><dt>Laporan harian</dt><dd>{{ $pct($l['rate']) }}<em>{{ $l['total'] }} laporan</em></dd></div>
<div class="metric"><dt>Tugas disetujui</dt><dd>{{ $t['approved'] }}<em>dari {{ $t['total'] }} tugas</em></dd></div>
<div class="metric"><dt>Tepat tenggat</dt><dd>{{ $pct($t['on_time_rate']) }}<em>{{ $t['on_time'] }} dari {{ $t['handed_in_with_deadline'] }}</em></dd></div>
</dl>
<div class="split">
<section class="pane panel"><div class="section-heading"><h2>Kehadiran</h2></div>
<div class="stack-sm">
<div class="actions" style="justify-content:space-between"><span>Tepat waktu</span><strong class="mono">{{ $a['on_time'] }} hari</strong></div>
<div class="actions" style="justify-content:space-between"><span>Terlambat</span><strong class="mono">{{ $a['late'] }} hari</strong></div>
<div class="actions" style="justify-content:space-between"><span>Izin / sakit (disetujui)</span><strong class="mono">{{ $a['leave'] }} hari</strong></div>
<div class="actions" style="justify-content:space-between"><span>Izin menunggu keputusan</span><strong class="mono">{{ $a['leave_pending'] }} hari</strong></div>
<div class="actions" style="justify-content:space-between"><span>Tanpa keterangan</span><strong class="mono">{{ $a['unexplained'] }} hari</strong></div>
</div></section>
<section class="pane panel"><div class="section-heading"><h2>Laporan harian</h2></div>
<div class="stack-sm">
<div class="actions" style="justify-content:space-between"><span>Total laporan</span><strong class="mono">{{ $l['total'] }}</strong></div>
<div class="actions" style="justify-content:space-between"><span>Disetujui</span><strong class="mono">{{ $l['approved'] }}</strong></div>
<div class="actions" style="justify-content:space-between"><span>Menunggu validasi</span><strong class="mono">{{ $l['submitted'] }}</strong></div>
<div class="actions" style="justify-content:space-between"><span>Perlu revisi</span><strong class="mono">{{ $l['revision'] }}</strong></div>
</div></section></div>
<div class="split" style="margin-top:28px">
<section class="pane panel"><div class="section-heading"><div><h2>Tugas</h2><p>Seluruh tugas, tidak terbatas pada periode di atas.</p></div></div>
<div class="stack-sm">
<div class="actions" style="justify-content:space-between"><span>Disetujui</span><strong class="mono">{{ $t['approved'] }} dari {{ $t['total'] }} ({{ $pct($t['rate']) }})</strong></div>
<div class="actions" style="justify-content:space-between"><span>Menunggu penilaian</span><strong class="mono">{{ $t['submitted'] }}</strong></div>
<div class="actions" style="justify-content:space-between"><span>Belum selesai</span><strong class="mono">{{ $t['open'] }}</strong></div>
<div class="actions" style="justify-content:space-between"><span>Lewat tenggat dan belum dikumpulkan</span><strong class="mono">{{ $t['overdue'] }}</strong></div>
<div class="actions" style="justify-content:space-between"><span>Dikumpulkan tepat tenggat</span><strong class="mono">{{ $t['on_time'] }} dari {{ $t['handed_in_with_deadline'] }}</strong></div>
</div></section>
<aside class="pane"><div class="panel subtle"><h2>Cara membaca</h2><div class="stack" style="margin-top:16px"><p class="help"><strong>Kehadiran</strong> = hari tepat waktu atau terlambat dibagi hari kerja.</p><p class="help"><strong>Laporan</strong> = laporan terisi dibagi hari kerja.</p><p class="help"><strong>Tepat tenggat</strong> dihitung dari tugas bertenggat yang sudah dikumpulkan. Waktu yang dipakai adalah pengumpulan terakhir.</p></div></div></aside></div>
<section class="section" style="margin-top:28px"><div class="section-heading"><div><h2>Rincian per minggu</h2><p>Maksimal 12 minggu terakhir pada periode.</p></div></div>
<div class="table-wrap"><table><thead><tr><th>Minggu</th><th>Hari kerja</th><th>Hadir</th><th>Terlambat</th><th>Izin</th><th>Laporan</th><th>Kehadiran</th></tr></thead><tbody>
@forelse($weeks as $week)<tr><td class="mono">{{ $week['label'] }}</td><td class="mono">{{ $week['workdays'] }}</td><td class="mono">{{ $week['present'] }}</td><td class="mono">{{ $week['late'] }}</td><td class="mono">{{ $week['leave'] }}</td><td class="mono">{{ $week['logs'] }}</td><td><div class="bar-row"><div class="bar" role="meter" aria-label="Kehadiran minggu {{ $week['label'] }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $week['rate'] ?? 0 }}"><span style="width: {{ $week['rate'] ?? 0 }}%"></span></div><span class="mono small">{{ $pct($week['rate']) }}</span></div></td></tr>
@empty<tr><td colspan="7"><x-empty title="Belum ada data mingguan" icon="inbox">Rincian muncul setelah ada hari kerja pada periode ini.</x-empty></td></tr>@endforelse
</tbody></table></div></section>
