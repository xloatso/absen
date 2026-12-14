@extends('layouts.app')
@section('title', 'Tugas')
@section('content')
<div class="page-heading"><div><p class="eyebrow">Mentor pembimbing</p><h1>Tugas peserta</h1><p>Beri tugas dan pantau status pengerjaan peserta bimbinganmu.</p></div><div class="actions"><a class="button" href="{{ route('mentor.tasks.create') }}"><x-icon name="plus"/>Buat tugas</a></div></div>
<dl class="metrics"><div class="metric"><dt>Total tugas</dt><dd>{{ $counts->sum() }}</dd></div><div class="metric"><dt>Menunggu penilaian</dt><dd>{{ $counts['submitted'] ?? 0 }}</dd></div><div class="metric"><dt>Belum selesai</dt><dd>{{ ($counts['todo'] ?? 0) + ($counts['in_progress'] ?? 0) + ($counts['revision'] ?? 0) }}</dd></div><div class="metric"><dt>Disetujui</dt><dd>{{ $counts['approved'] ?? 0 }}</dd></div></dl>
<form method="GET" class="toolbar">
<div class="field search"><label for="task-q">Cari judul</label><input id="task-q" type="search" name="q" value="{{ request('q') }}" maxlength="100" placeholder="Judul tugas"></div>
<div class="field"><label for="task-peserta">Peserta</label><select id="task-peserta" name="peserta"><option value="">Semua peserta</option>@foreach($participants as $participant)<option value="{{ $participant->id }}" @selected((string) request('peserta') === (string) $participant->id)>{{ $participant->name }}</option>@endforeach</select></div>
<div class="field"><label for="task-status">Status</label><select id="task-status" name="status"><option value="">Semua status</option>@foreach(['todo'=>'Belum dikerjakan','in_progress'=>'Dikerjakan','submitted'=>'Menunggu penilaian','revision'=>'Perlu revisi','approved'=>'Disetujui'] as $key => $label)<option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>@endforeach</select></div>
<button class="secondary"><x-icon name="filter"/>Terapkan</button>@if(request()->hasAny(['q','peserta','status']))<a class="button quiet" href="{{ route('mentor.tasks.index') }}">Reset</a>@endif
</form>
<div class="table-wrap"><table><thead><tr><th>Tugas</th><th>Peserta</th><th>Tenggat</th><th>Status</th><th>Dikumpulkan</th><th></th></tr></thead><tbody>
@forelse($tasks as $task)<tr><td><a class="row-link" href="{{ route('mentor.tasks.show', $task) }}">{{ $task->judul }}</a></td><td>{{ $task->user->name }}</td><td class="mono">{{ $task->tenggat?->format('d M Y') ?? '-' }}</td><td><x-task-status :task="$task"/></td><td class="mono">{{ $task->submitted_at?->timezone('Asia/Jakarta')->format('d M Y H:i') ?? '-' }}</td><td><a class="button quiet" href="{{ route('mentor.tasks.show', $task) }}" aria-label="Buka tugas {{ $task->judul }} untuk {{ $task->user->name }}">Buka</a></td></tr>
@empty<tr><td colspan="6"><x-empty title="Belum ada tugas yang sesuai" icon="inbox">Buat tugas baru atau ubah filter untuk melihat tugas lain.</x-empty></td></tr>@endforelse
</tbody></table></div>
<div class="table-foot"><span>{{ $tasks->total() }} tugas</span>{{ $tasks->links() }}</div>
@endsection
