@extends('layouts.app')
@section('title', 'Tugas')
@section('content')
<div class="page-heading"><div><p class="eyebrow">Tugas peserta</p><h1>Tugas</h1><p>Kerjakan tugas dari mentor dan kumpulkan hasilnya tepat waktu.</p></div></div>
<dl class="metrics"><div class="metric"><dt>Belum dikerjakan</dt><dd>{{ $counts['todo'] ?? 0 }}</dd></div><div class="metric"><dt>Dikerjakan</dt><dd>{{ $counts['in_progress'] ?? 0 }}</dd></div><div class="metric"><dt>Perlu revisi</dt><dd>{{ $counts['revision'] ?? 0 }}</dd></div><div class="metric"><dt>Menunggu penilaian</dt><dd>{{ $counts['submitted'] ?? 0 }}</dd></div><div class="metric"><dt>Disetujui</dt><dd>{{ $counts['approved'] ?? 0 }}</dd></div></dl>
<form method="GET" class="toolbar"><div class="field"><label for="task-status">Status</label><select id="task-status" name="status"><option value="">Semua status</option>@foreach(['todo'=>'Belum dikerjakan','in_progress'=>'Dikerjakan','revision'=>'Perlu revisi','submitted'=>'Menunggu penilaian','approved'=>'Disetujui'] as $key => $label)<option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>@endforeach</select></div><button class="secondary"><x-icon name="filter"/>Terapkan</button>@if(request()->filled('status'))<a class="button quiet" href="{{ route('peserta.tasks.index') }}">Reset</a>@endif</form>
<div class="table-wrap"><table><thead><tr><th>Tugas</th><th>Tenggat</th><th>Status</th><th></th></tr></thead><tbody>
@forelse($tasks as $task)<tr><td><a class="row-link" href="{{ route('peserta.tasks.show', $task) }}">{{ $task->judul }}</a></td><td class="mono">{{ $task->tenggat?->format('d M Y') ?? '-' }}</td><td><x-task-status :task="$task"/></td><td><a class="button quiet" href="{{ route('peserta.tasks.show', $task) }}" aria-label="Buka tugas {{ $task->judul }}">Buka</a></td></tr>
@empty<tr><td colspan="4"><x-empty title="Belum ada tugas" icon="clipboard-list">Tugas dari mentor akan tampil di sini.</x-empty></td></tr>@endforelse
</tbody></table></div>
<div class="table-foot"><span>{{ $tasks->total() }} tugas</span>{{ $tasks->links() }}</div>
@endsection
