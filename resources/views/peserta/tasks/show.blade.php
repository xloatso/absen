@extends('layouts.app')
@section('title', 'Detail tugas')
@section('content')
<a class="button quiet" style="padding-left:0;margin-bottom:18px" href="{{ route('peserta.tasks.index') }}"><x-icon name="arrow-left"/>Kembali ke daftar tugas</a>
<div class="page-heading"><div><p class="eyebrow">Dari {{ $task->creator->name }}</p><h1>{{ $task->judul }}</h1><p>Tenggat {{ $task->tenggat?->format('d M Y') ?? 'tidak ditentukan' }} - <x-task-status :task="$task"/></p></div>
@if(in_array($task->status, ['todo','revision']))<form method="POST" action="{{ route('peserta.tasks.start', $task) }}">@csrf @method('PATCH')<button class="secondary"><x-icon name="play"/>Tandai sedang dikerjakan</button></form>@endif</div>
<div class="split">
<section class="pane panel"><div class="section-heading"><h2>Deskripsi tugas</h2></div>@if($task->deskripsi)<p class="text-content">{{ $task->deskripsi }}</p>@else<p class="help">Mentor tidak menambahkan deskripsi.</p>@endif
@if($task->catatan_mentor)<div class="inset" style="margin-top:18px"><p class="small muted">Catatan mentor - {{ $task->reviewer?->name ?? 'mentor' }}@if($task->reviewed_at), {{ $task->reviewed_at->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB @endif</p><p class="text-content">{{ $task->catatan_mentor }}</p></div>@endif</section>
<section class="pane panel"><div class="section-heading"><h2>Pengumpulan</h2></div>
@if($task->status === 'approved')<div class="notice" role="status"><x-icon name="circle-check"/><span>Tugas ini sudah disetujui mentor dan tidak dapat diubah.</span></div>
@elseif($task->status === 'submitted')<div class="notice" role="status"><x-icon name="clock-3"/><span>Tugas sudah dikumpulkan dan menunggu penilaian mentor.</span></div>@endif
@if($task->submitted_at)<p class="help" style="margin-bottom:12px">Dikumpulkan {{ $task->submitted_at->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB</p>@if($task->catatan_pengumpulan)<div class="inset" style="margin-bottom:12px"><p class="small muted">Catatan pengumpulan</p><p class="text-content">{{ $task->catatan_pengumpulan }}</p></div>@endif @if($task->lampiran_path)<p style="margin-bottom:14px"><a class="button secondary" href="{{ route('peserta.tasks.attachment', $task) }}"><x-icon name="download"/>Unduh lampiran</a></p>@endif @endif
@if($task->isOpen())<form class="stack" method="POST" action="{{ route('peserta.tasks.submit', $task) }}" enctype="multipart/form-data">@csrf
<div class="field"><label for="note">Catatan pengumpulan</label><textarea id="note" name="catatan_pengumpulan" rows="5" maxlength="2000" placeholder="Jelaskan hasil pekerjaan atau tempel tautan hasil kerja (misalnya folder atau repositori).">{{ old('catatan_pengumpulan') }}</textarea></div>
<div class="field"><label for="attachment">Lampiran <span class="muted">(opsional bila catatan diisi)</span></label><input id="attachment" type="file" name="lampiran" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.zip,.txt"><span class="help">PDF, gambar, Office, ZIP, atau TXT - Maks. 4 MB. Hanya dapat diakses olehmu dan mentor.</span></div>
<div><button><x-icon name="send"/>{{ $task->status === 'revision' ? 'Kumpulkan ulang' : 'Kumpulkan tugas' }}</button></div></form>@endif
</section></div>
@endsection
