@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
<div class="page-heading"><div><p class="eyebrow">Ruang kerja peserta</p><h1>Halo, {{ auth()->user()->name }}</h1><p>Ringkasan kehadiran dan laporan harianmu.</p></div><span class="small muted">{{ now('Asia/Jakarta')->translatedFormat('l, d F Y') }}</span></div>
<dl class="metrics"><div class="metric"><dt>Tepat waktu</dt><dd>{{ $summary['tepat_waktu'] }}<em>hari</em></dd></div><div class="metric"><dt>Terlambat</dt><dd>{{ $summary['terlambat'] }}<em>hari</em></dd></div><div class="metric"><dt>Izin / sakit</dt><dd>{{ $summary['izin_sakit'] }}<em>hari</em></dd></div><div class="metric"><dt>Laporan terisi</dt><dd>{{ $summary['laporan_terisi'] }}<em>laporan</em></dd></div></dl>
<div class="split">
<section class="pane panel"><div class="section-heading"><h2>Kehadiran hari ini</h2><x-status :value="$todayAttendance?->status"/></div>
<p class="small muted">Jadwal {{ substr(auth()->user()->jam_masuk_standar,0,5) }} - {{ substr(auth()->user()->jam_pulang_standar,0,5) }} WIB</p>
<dl class="time-pair"><div><dt>Masuk</dt><dd>{{ $todayAttendance?->clock_in ?? '-' }}</dd></div><div><dt>Pulang</dt><dd>{{ $todayAttendance?->clock_out ?? '-' }}</dd></div></dl>
<p class="help" style="margin-bottom:16px">@if($todayAttendance?->clock_out)Kehadiran hari ini selesai.@elseif($todayAttendance?->clock_in)Kamu sudah Clock-In. Jangan lupa Clock-Out dengan foto saat selesai.@elseif(in_array($todayAttendance?->status_izin,['pending','approved']))Pengajuan izin hari ini sedang diproses atau telah disetujui.@else Kamu belum absen hari ini. Clock-In memakai foto dari kamera.@endif</p>
<a class="button" href="{{ route('peserta.attendance') }}"><x-icon name="camera"/>Buka halaman absensi</a></section>
<section class="pane panel"><div class="section-heading"><h2>Laporan harian hari ini</h2>@if($todayLog)<x-status :value="$todayLog->status_validasi"/>@endif</div>
@if($todayLog)<p class="text-content">{{ \Illuminate\Support\Str::limit($todayLog->kegiatan, 220) }}</p>@if($todayLog->catatan_mentor)<div class="inset" style="margin-top:14px"><p class="small muted">Catatan mentor</p><p class="text-content">{{ $todayLog->catatan_mentor }}</p></div>@endif
@else<x-empty title="Laporan belum diisi" icon="notebook-pen">Isi laporan sebelum pukul 00:00 WIB.</x-empty>@endif
<a class="button secondary" style="margin-top:18px" href="{{ route('peserta.daily-logs') }}"><x-icon name="notebook-pen"/>{{ $todayLog ? 'Lihat laporan' : 'Isi laporan harian' }}</a></section></div>
<div class="split" style="margin-top:28px">
<section class="pane panel"><div class="section-heading"><div><h2>Tugas</h2><p>{{ ($taskCounts['todo'] ?? 0) + ($taskCounts['in_progress'] ?? 0) + ($taskCounts['revision'] ?? 0) }} perlu dikerjakan - {{ $taskCounts['submitted'] ?? 0 }} menunggu penilaian</p></div><a class="button quiet" href="{{ route('peserta.tasks.index') }}">Semua tugas<x-icon name="arrow-right"/></a></div>
@forelse($upcomingTasks as $task)<div class="actions" style="justify-content:space-between;margin-bottom:10px"><span><a class="row-link" href="{{ route('peserta.tasks.show', $task) }}">{{ $task->judul }}</a><span class="muted small"> - {{ $task->tenggat ? 'tenggat '.$task->tenggat->format('d M Y') : 'tanpa tenggat' }}</span></span><x-task-status :task="$task"/></div>
@empty<x-empty title="Tidak ada tugas aktif" icon="clipboard-list">Tugas baru dari mentor akan tampil di sini.</x-empty>@endforelse</section>
<section class="pane panel"><div class="section-heading"><div><h2>Materi belajar</h2><p>{{ $materialTotal }} materi tersedia</p></div><a class="button quiet" href="{{ route('peserta.materials.index') }}">Semua materi<x-icon name="arrow-right"/></a></div>
@forelse($latestMaterials as $material)<div style="margin-bottom:10px"><a class="row-link" href="{{ route('peserta.materials.show', $material) }}">{{ $material->judul }}</a>@if($material->kategori)<span class="muted small"> - {{ $material->kategori }}</span>@endif</div>
@empty<x-empty title="Belum ada materi" icon="book-open">Materi dari mentor akan tampil di sini setelah diterbitkan.</x-empty>@endforelse</section></div>
<section class="panel" style="margin-top:28px"><div class="section-heading"><div><h2>Progres PKL</h2><p>Ringkasan sejak awal praktik.</p></div><a class="button quiet" href="{{ route('peserta.progress') }}">Lihat progres<x-icon name="arrow-right"/></a></div>
<dl class="metrics" style="margin-bottom:0"><div class="metric"><dt>Kehadiran</dt><dd>{{ $progress['attendance']['rate'] === null ? '-' : $progress['attendance']['rate'].'%' }}</dd></div><div class="metric"><dt>Laporan harian</dt><dd>{{ $progress['logs']['rate'] === null ? '-' : $progress['logs']['rate'].'%' }}</dd></div><div class="metric"><dt>Tugas disetujui</dt><dd>{{ $progress['tasks']['approved'] }}<em>dari {{ $progress['tasks']['total'] }}</em></dd></div></dl></section>
<section class="section" style="margin-top:28px"><div class="section-heading"><div><h2>Feedback mentor terbaru</h2><p>Catatan dari laporan harian yang sudah ditinjau.</p></div></div>
@forelse($feedback as $log)<article class="log-entry"><div class="log-meta"><strong>{{ $log->tanggal->format('d M Y') }}</strong><x-status :value="$log->status_validasi"/>@if($log->reviewer)<span class="small muted">oleh {{ $log->reviewer->name }}</span>@endif</div><p class="text-content">{{ $log->catatan_mentor }}</p></article>
@empty<x-empty title="Belum ada feedback" icon="inbox">Catatan mentor pada laporan harianmu akan tampil di sini.</x-empty>@endforelse</section>
@endsection
