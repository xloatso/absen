@extends('layouts.app')
@section('title', 'Detail tugas')
@section('content')
<a class="button quiet" style="padding-left:0;margin-bottom:18px" href="{{ route('mentor.tasks.index') }}"><x-icon name="arrow-left"/>Kembali ke daftar tugas</a>
<div class="page-heading"><div><p class="eyebrow">Tugas untuk {{ $task->user->name }}</p><h1>{{ $task->judul }}</h1><p>Tenggat {{ $task->tenggat?->format('d M Y') ?? 'tidak ditentukan' }} - <x-task-status :task="$task"/></p></div><div class="actions"><a class="button secondary" href="{{ route('mentor.tasks.edit', $task) }}"><x-icon name="pencil"/>Ubah</a></div></div>
<div class="split">
<section class="pane panel"><div class="section-heading"><h2>Deskripsi tugas</h2></div>@if($task->deskripsi)<p class="text-content">{{ $task->deskripsi }}</p>@else<p class="help">Tidak ada deskripsi.</p>@endif</section>
<section class="pane panel"><div class="section-heading"><h2>Pengumpulan peserta</h2></div>
@if($task->submitted_at)<p class="help" style="margin-bottom:14px">Dikumpulkan {{ $task->submitted_at->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</p>@if($task->catatan_pengumpulan)<div class="inset" style="margin-bottom:14px"><p class="small muted">Catatan peserta</p><p class="text-content">{{ $task->catatan_pengumpulan }}</p></div>@endif @if($task->lampiran_path)<p style="margin-bottom:14px"><a class="button secondary" href="{{ route('mentor.tasks.attachment', $task) }}"><x-icon name="download"/>Unduh lampiran</a></p>@endif
@else<x-empty title="Belum dikumpulkan" icon="inbox">Pengumpulan {{ $task->user->name }} akan tampil di sini.</x-empty>@endif
@if($task->reviewed_at)<div class="inset" style="margin-bottom:14px"><p class="small muted">Penilaian terakhir - {{ $task->reviewer?->name ?? 'mentor' }}, {{ $task->reviewed_at->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</p>@if($task->catatan_mentor)<p class="text-content">{{ $task->catatan_mentor }}</p>@endif</div>@endif
@if($task->status === 'submitted')<form class="stack" method="POST" action="{{ route('mentor.tasks.review', $task) }}">@csrf @method('PATCH')<div class="field"><label for="review-note">Catatan untuk peserta <span class="muted">(wajib bila meminta revisi)</span></label><textarea id="review-note" name="catatan_mentor" maxlength="1000">{{ old('catatan_mentor') }}</textarea></div><div class="actions"><button name="status" value="approved"><x-icon name="check"/>Setujui tugas</button><button class="secondary" name="status" value="revision"><x-icon name="rotate-ccw"/>Minta revisi</button></div></form>@endif
</section></div>
<section class="section"><h2>Hapus tugas</h2><p class="help" style="margin:8px 0 16px">Tugas beserta lampiran pengumpulan akan dihapus permanen.</p><form method="POST" action="{{ route('mentor.tasks.destroy', $task) }}" data-confirm="Hapus tugas ini beserta lampirannya? Tindakan ini tidak dapat dibatalkan.">@csrf @method('DELETE')<button class="danger"><x-icon name="trash-2"/>Hapus tugas</button></form></section>
@endsection
