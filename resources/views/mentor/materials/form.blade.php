@extends('layouts.app')
@section('title', $material ? 'Ubah materi' : 'Tambah materi')
@section('content')
@php $jenis = old('jenis', $material?->jenis ?? 'link'); @endphp
<a class="button quiet" style="padding-left:0;margin-bottom:18px" href="{{ route('mentor.materials.index') }}"><x-icon name="arrow-left"/>Kembali ke materi</a>
<div class="page-heading"><div><p class="eyebrow">Materi belajar</p><h1>{{ $material ? 'Ubah materi' : 'Tambah materi' }}</h1><p>Materi yang diterbitkan terlihat oleh seluruh peserta bimbinganmu.</p></div></div>
<form class="stack" style="max-width:720px" method="POST" action="{{ $material ? route('mentor.materials.update', $material) : route('mentor.materials.store') }}" enctype="multipart/form-data">@csrf @if($material) @method('PATCH') @endif
<div class="field"><label for="judul">Judul</label><input id="judul" name="judul" value="{{ old('judul', $material?->judul) }}" maxlength="255" required></div>
<div class="form-grid"><div class="field"><label for="kategori">Kategori <span class="muted">(opsional)</span></label><input id="kategori" name="kategori" value="{{ old('kategori', $material?->kategori) }}" maxlength="80" placeholder="Misalnya: Panduan, Tutorial"></div>
<div class="field"><label for="jenis">Jenis materi</label><select id="jenis" name="jenis">@foreach(['link' => 'Tautan', 'file' => 'Berkas', 'text' => 'Teks / panduan'] as $key => $label)<option value="{{ $key }}" @selected($jenis === $key)>{{ $label }}</option>@endforeach</select><span class="help">Isi hanya bagian yang sesuai jenis. Bagian lain diabaikan.</span></div></div>
<div class="field"><label for="deskripsi">Deskripsi <span class="muted">(opsional)</span></label><textarea id="deskripsi" name="deskripsi" rows="3" maxlength="2000">{{ old('deskripsi', $material?->deskripsi) }}</textarea></div>
<div class="field"><label for="url">Tautan <span class="muted">(untuk jenis Tautan)</span></label><input id="url" name="url" type="url" value="{{ old('url', $material?->url) }}" maxlength="2048" placeholder="https://"></div>
<div class="field"><label for="berkas">Berkas <span class="muted">(untuk jenis Berkas)</span></label><input id="berkas" type="file" name="berkas" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.zip,.txt"><span class="help">PDF, gambar, Office, ZIP, atau TXT - Maks. 4 MB.@if($material?->file_path) Berkas saat ini tersimpan. Unggah berkas baru untuk menggantinya.@endif</span></div>
<div class="field"><label for="konten">Konten <span class="muted">(untuk jenis Teks)</span></label><textarea id="konten" name="konten" rows="10" maxlength="20000" placeholder="Tulis panduan atau penjelasan di sini.">{{ old('konten', $material?->konten) }}</textarea></div>
<input type="hidden" name="is_published" value="0"><label class="check"><input type="checkbox" name="is_published" value="1" @checked(old('is_published', $material?->is_published ?? false))><span>Terbitkan sekarang<br><span class="help">Materi draf tidak terlihat oleh peserta.</span></span></label>
<div class="actions"><button><x-icon name="save"/>{{ $material ? 'Simpan perubahan' : 'Simpan materi' }}</button><a class="button secondary" href="{{ route('mentor.materials.index') }}">Batal</a></div>
</form>
@endsection
