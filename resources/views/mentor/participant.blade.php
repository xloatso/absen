@extends('layouts.app')
@section('title','Detail peserta')
@section('content')
<a class="button quiet" style="padding-left:0;margin-bottom:18px" href="{{ route('mentor.monitoring',['tanggal'=>$tanggal]) }}"><x-icon name="arrow-left"/>Kembali ke monitoring</a><div class="page-heading"><div><h1>{{ $participant->name }}</h1><p>{{ $participant->email }} - {{ $participant->phone }}</p></div><form method="GET" class="actions"><div class="field"><label for="detail-date">Tanggal peninjauan</label><input id="detail-date" type="date" name="tanggal" value="{{ $tanggal }}" required></div><button class="secondary" style="align-self:end">Tampilkan</button></form></div>
<div class="split"><section class="pane panel"><div class="section-heading"><h2>Kehadiran & izin</h2><x-status :value="$att?->status"/></div><dl class="time-pair"><div><dt>Masuk</dt><dd>{{ $att?->clock_in ?? '-' }}</dd></div><div><dt>Pulang</dt><dd>{{ $att?->clock_out ?? '-' }}</dd></div></dl>
@if($att && in_array($att->status,['izin','sakit']))<div class="stack"><div><p class="small muted">Alasan pengajuan</p><p class="text-content">{{ $att->keterangan_izin }}</p></div><x-status :value="$att->status_izin"/>@if($att->bukti_izin_path)<div><a class="button secondary" href="{{ route('mentor.evidence',$att) }}"><x-icon name="download"/>Unduh bukti</a></div>@endif
<form class="stack" method="POST" action="{{ route('mentor.attendance.verify',$att) }}">@csrf @method('PATCH')<div class="field"><label for="leave-review">Catatan keputusan</label><textarea id="leave-review" name="catatan_mentor" maxlength="500">{{ old('catatan_mentor',$att->catatan_mentor) }}</textarea></div><div class="actions"><button name="status_verifikasi" value="approved"><x-icon name="check"/>Setujui izin</button><button class="secondary" name="status_verifikasi" value="rejected"><x-icon name="x"/>Tolak izin</button></div></form></div>
@elseif($att)<p class="help">Terlambat {{ $att->menit_terlambat }} menit - Durasi kerja {{ $att->durasi_kerja_menit ?? 0 }} menit.</p>@else<p class="help">Belum ada kehadiran untuk tanggal ini.</p>@endif
@if($att?->clock_in)
<details class="disclosure" style="margin-top:18px">
    <summary>Reset absensi</summary>
    <div>
        <form method="POST" class="stack" action="{{ route('mentor.attendance.reset', $att) }}" data-confirm="Reset absensi {{ $participant->name }} tanggal {{ $att->tanggal->format('d/m/Y') }}? Tindakan ini tidak dapat dibatalkan.">
            @csrf @method('DELETE')
            <input type="hidden" name="tanggal" value="{{ $tanggal }}">
            <p class="help">Jam masuk dan pulang akan dihapus. Akun dan laporan harian tetap tersimpan. Peserta hanya bisa absen ulang untuk hari ini.</p>
            <label class="check"><input type="checkbox" name="confirm" value="1" required>Hapus absensi {{ $participant->name }} tanggal {{ $att->tanggal->format('d/m/Y') }}</label>
            <div><button class="danger">Reset absensi</button></div>
        </form>
    </div>
</details>
@endif
</section>
<section class="pane"><div class="section-heading"><h2>Laporan harian</h2>@if($log)<x-status :value="$log->status_validasi"/>@endif</div>@if($log)<div class="stack"><p class="text-content">{{ $log->kegiatan }}</p>@if($log->kendala)<div class="inset"><p class="small muted">Kendala</p><p class="text-content">{{ $log->kendala }}</p></div>@endif<form class="stack" method="POST" action="{{ route('mentor.daily-logs.validate',$log) }}">@csrf @method('PATCH')<div class="field"><label for="log-review">Catatan untuk peserta</label><textarea id="log-review" name="catatan_mentor" maxlength="500">{{ old('catatan_mentor',$log->catatan_mentor) }}</textarea></div><div class="actions"><button name="status_validasi" value="approved"><x-icon name="check"/>Setujui laporan</button><button class="secondary" name="status_validasi" value="revision">Minta revisi</button></div></form></div>@else<x-empty title="Laporan belum diisi" icon="notebook-pen">Laporan peserta untuk tanggal ini akan ditampilkan setelah dikirim.</x-empty>@endif</section></div>
<section class="section" style="margin-top:32px"><div class="section-heading"><div><h2>Data peserta</h2><p>Perubahan jadwal berlaku untuk pencatatan kehadiran berikutnya.</p></div></div><form class="stack" method="POST" action="{{ route('mentor.peserta.update',$participant) }}">@csrf @method('PATCH')@include('mentor.partials.participant-form')<div><button class="secondary"><x-icon name="save"/>Simpan data peserta</button></div></form></section>
<section class="section"><h2>Hapus peserta</h2><p class="help" style="margin:8px 0 16px">Penghapusan juga menghapus seluruh riwayat absensi, laporan, dan bukti izin peserta. Tindakan ini tidak dapat dibatalkan.</p><form method="POST" action="{{ route('mentor.peserta.destroy',$participant) }}" data-confirm="Hapus peserta ini beserta seluruh riwayatnya? Tindakan ini tidak dapat dibatalkan.">@csrf @method('DELETE')<button class="danger"><x-icon name="trash-2"/>Hapus peserta</button></form></section>
@endsection
