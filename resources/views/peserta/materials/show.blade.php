@extends('layouts.app')
@section('title', 'Materi belajar')
@section('content')
<a class="button quiet" style="padding-left:0;margin-bottom:18px" href="{{ route('peserta.materials.index') }}"><x-icon name="arrow-left"/>Kembali ke materi</a>
<div class="page-heading"><div><p class="eyebrow">{{ $material->kategori ?? 'Materi belajar' }}</p><h1>{{ $material->judul }}</h1>@if($material->deskripsi)<p>{{ $material->deskripsi }}</p>@endif</div></div>
<section class="panel" style="max-width:820px">
@if($material->jenis === 'link')<p class="help" style="margin-bottom:14px">Tautan ini membuka situs di luar aplikasi.</p><a class="button" href="{{ $material->url }}" target="_blank" rel="noopener noreferrer"><x-icon name="external-link"/>Buka tautan</a><p class="small muted mono" style="margin-top:12px;overflow-wrap:anywhere">{{ $material->url }}</p>
@elseif($material->jenis === 'file')<a class="button" href="{{ route('peserta.materials.file', $material) }}"><x-icon name="download"/>Unduh berkas</a>
@else<p class="text-content">{{ $material->konten }}</p>@endif
</section>
@endsection
