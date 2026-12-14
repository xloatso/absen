@extends('layouts.app')
@section('title', 'Materi belajar')
@section('content')
<div class="page-heading"><div><p class="eyebrow">Mentor pembimbing</p><h1>Materi belajar</h1><p>Bagikan panduan, tautan, dan berkas belajar untuk peserta bimbinganmu.</p></div><div class="actions"><a class="button" href="{{ route('mentor.materials.create') }}"><x-icon name="plus"/>Tambah materi</a></div></div>
<dl class="metrics"><div class="metric"><dt>Total materi</dt><dd>{{ $total }}</dd></div><div class="metric"><dt>Terbit</dt><dd>{{ $published }}</dd></div><div class="metric"><dt>Draf</dt><dd>{{ $total - $published }}</dd></div></dl>
<form method="GET" class="toolbar">
<div class="field search"><label for="mat-q">Cari judul</label><input id="mat-q" type="search" name="q" value="{{ request('q') }}" maxlength="100" placeholder="Judul materi"></div>
<div class="field"><label for="mat-cat">Kategori</label><select id="mat-cat" name="kategori"><option value="">Semua kategori</option>@foreach($categories as $category)<option value="{{ $category }}" @selected(request('kategori') === $category)>{{ $category }}</option>@endforeach</select></div>
<div class="field"><label for="mat-status">Status</label><select id="mat-status" name="status"><option value="">Semua</option><option value="terbit" @selected(request('status') === 'terbit')>Terbit</option><option value="draf" @selected(request('status') === 'draf')>Draf</option></select></div>
<button class="secondary"><x-icon name="filter"/>Terapkan</button>@if(request()->hasAny(['q','kategori','status']))<a class="button quiet" href="{{ route('mentor.materials.index') }}">Reset</a>@endif
</form>
<div class="table-wrap"><table><thead><tr><th>Judul</th><th>Kategori</th><th>Jenis</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
@forelse($materials as $material)<tr><td><strong>{{ $material->judul }}</strong>@if($material->deskripsi)<p class="small muted">{{ \Illuminate\Support\Str::limit($material->deskripsi, 90) }}</p>@endif</td><td>{{ $material->kategori ?? '-' }}</td><td>{{ ['link' => 'Tautan', 'file' => 'Berkas', 'text' => 'Teks'][$material->jenis] ?? $material->jenis }}</td><td><span class="status {{ $material->is_published ? 'good' : '' }}">{{ $material->is_published ? 'Terbit' : 'Draf' }}</span></td>
<td><div class="actions">@if($material->jenis === 'file')<a class="button quiet" href="{{ route('mentor.materials.file', $material) }}" aria-label="Unduh berkas {{ $material->judul }}"><x-icon name="download"/></a>@elseif($material->jenis === 'link')<a class="button quiet" href="{{ $material->url }}" target="_blank" rel="noopener noreferrer" aria-label="Buka tautan {{ $material->judul }}"><x-icon name="external-link"/></a>@endif
<a class="button quiet" href="{{ route('mentor.materials.edit', $material) }}" aria-label="Ubah {{ $material->judul }}"><x-icon name="pencil"/></a>
<form method="POST" action="{{ route('mentor.materials.publish', $material) }}">@csrf @method('PATCH')<button class="secondary">{{ $material->is_published ? 'Sembunyikan' : 'Terbitkan' }}</button></form>
<form method="POST" action="{{ route('mentor.materials.destroy', $material) }}" data-confirm="Hapus materi ini? Tindakan ini tidak dapat dibatalkan.">@csrf @method('DELETE')<button class="danger" aria-label="Hapus {{ $material->judul }}"><x-icon name="trash-2"/></button></form></div></td></tr>
@empty<tr><td colspan="5"><x-empty title="Belum ada materi" icon="book-open">Tambahkan materi pertama untuk peserta bimbinganmu.</x-empty></td></tr>@endforelse
</tbody></table></div>
<div class="table-foot"><span>{{ $materials->total() }} materi</span>{{ $materials->links() }}</div>
@endsection
