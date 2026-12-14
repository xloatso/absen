@extends('layouts.app')
@section('title', 'Materi belajar')
@section('content')
<div class="page-heading"><div><p class="eyebrow">Belajar</p><h1>Materi belajar</h1><p>Panduan dan sumber belajar dari mentor pembimbingmu.</p></div></div>
<form method="GET" class="toolbar"><div class="field search"><label for="mat-q">Cari judul</label><input id="mat-q" type="search" name="q" value="{{ request('q') }}" maxlength="100" placeholder="Judul materi"></div><div class="field"><label for="mat-cat">Kategori</label><select id="mat-cat" name="kategori"><option value="">Semua kategori</option>@foreach($categories as $category)<option value="{{ $category }}" @selected(request('kategori') === $category)>{{ $category }}</option>@endforeach</select></div><button class="secondary"><x-icon name="filter"/>Terapkan</button>@if(request()->hasAny(['q','kategori']))<a class="button quiet" href="{{ route('peserta.materials.index') }}">Reset</a>@endif</form>
@forelse($materials as $material)<article class="log-entry"><div class="log-meta"><strong><a href="{{ route('peserta.materials.show', $material) }}">{{ $material->judul }}</a></strong><span class="status">{{ ['link' => 'Tautan', 'file' => 'Berkas', 'text' => 'Panduan'][$material->jenis] ?? $material->jenis }}</span>@if($material->kategori)<span class="small muted">{{ $material->kategori }}</span>@endif</div>@if($material->deskripsi)<p class="text-content">{{ \Illuminate\Support\Str::limit($material->deskripsi, 200) }}</p>@endif</article>
@empty<x-empty title="Belum ada materi" icon="book-open">Materi dari mentor akan tampil di sini setelah diterbitkan.</x-empty>@endforelse
<div class="table-foot"><span>{{ $materials->total() }} materi</span>{{ $materials->links() }}</div>
@endsection
