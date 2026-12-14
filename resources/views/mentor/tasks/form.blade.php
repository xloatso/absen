@extends('layouts.app')
@section('title', $task ? 'Ubah tugas' : 'Buat tugas')
@section('content')
<a class="button quiet" style="padding-left:0;margin-bottom:18px" href="{{ $task ? route('mentor.tasks.show', $task) : route('mentor.tasks.index') }}"><x-icon name="arrow-left"/>Kembali</a>
<div class="page-heading"><div><p class="eyebrow">Tugas peserta</p><h1>{{ $task ? 'Ubah tugas' : 'Buat tugas' }}</h1><p>{{ $task ? 'Perubahan berlaku untuk '.$task->user->name.'.' : 'Satu tugas dibuat terpisah untuk tiap peserta yang dipilih.' }}</p></div></div>
<form class="stack" style="max-width:720px" method="POST" action="{{ $task ? route('mentor.tasks.update', $task) : route('mentor.tasks.store') }}">@csrf @if($task) @method('PATCH') @endif
<div class="field"><label for="judul">Judul</label><input id="judul" name="judul" value="{{ old('judul', $task?->judul) }}" maxlength="255" required></div>
<div class="field"><label for="deskripsi">Deskripsi <span class="muted">(opsional)</span></label><textarea id="deskripsi" name="deskripsi" rows="6" maxlength="5000" placeholder="Jelaskan apa yang harus dikerjakan dan hasil yang diharapkan.">{{ old('deskripsi', $task?->deskripsi) }}</textarea></div>
<div class="field" style="max-width:260px"><label for="tenggat">Tenggat <span class="muted">(opsional)</span></label><input id="tenggat" type="date" name="tenggat" value="{{ old('tenggat', $task?->tenggat?->toDateString()) }}" @unless($task) min="{{ now('Asia/Jakarta')->toDateString() }}" @endunless></div>
@unless($task)
<fieldset class="field" style="border:1px solid var(--line);border-radius:6px;padding:16px;margin:0"><legend class="label" style="padding:0 6px">Peserta penerima</legend>
@if($participants->isEmpty())<p class="help">Belum ada peserta bimbingan. Daftarkan peserta di halaman Monitoring terlebih dahulu.</p>
@else<label class="check"><input type="checkbox" name="semua" value="1" @checked(old('semua'))><span>Semua peserta bimbingan ({{ $participants->count() }})</span></label>
<div class="form-grid" style="margin-top:12px">@foreach($participants as $participant)<label class="check"><input type="checkbox" name="peserta_ids[]" value="{{ $participant->id }}" @checked(in_array($participant->id, (array) old('peserta_ids', [])))><span>{{ $participant->name }}</span></label>@endforeach</div>@endif
</fieldset>
@endunless
<div class="actions"><button><x-icon name="save"/>{{ $task ? 'Simpan perubahan' : 'Buat tugas' }}</button><a class="button secondary" href="{{ $task ? route('mentor.tasks.show', $task) : route('mentor.tasks.index') }}">Batal</a></div>
</form>
@endsection
