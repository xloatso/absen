@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
<div class="page-heading"><div><p class="eyebrow">Mentor pembimbing</p><h1>Dashboard</h1><p>Ringkasan hari ini dan hal yang perlu kamu tindak lanjuti.</p></div><div class="actions"><span class="small muted">{{ now('Asia/Jakarta')->translatedFormat('l, d F Y') }}</span><a class="button secondary" href="{{ route('mentor.monitoring') }}"><x-icon name="layout-dashboard"/>Buka monitoring</a></div></div>
<dl class="metrics"><div class="metric"><dt>Peserta</dt><dd>{{ $rekap['total_peserta'] }}</dd></div><div class="metric"><dt>Hadir</dt><dd>{{ $rekap['hadir'] }}</dd></div><div class="metric"><dt>Terlambat</dt><dd>{{ $rekap['terlambat'] }}</dd></div><div class="metric"><dt>Izin / sakit</dt><dd>{{ $rekap['izin_sakit'] }}</dd></div><div class="metric"><dt>Belum absen</dt><dd>{{ $rekap['belum_absen'] }}</dd></div></dl>
<div class="split">
<section class="pane panel"><div class="section-heading"><div><h2>Perlu tindakan</h2><p>Tinjau pengajuan dan laporan peserta.</p></div></div>
<h3>Izin menunggu keputusan ({{ $pendingLeavesTotal }})</h3>
<div class="stack-sm" style="margin:10px 0 22px">@forelse($pendingLeaves as $leave)<div class="actions" style="justify-content:space-between"><span>{{ $leave->user->name }} <span class="muted small">- <x-status :value="$leave->status"/> - {{ $leave->tanggal->format('d M Y') }}</span></span><a class="button quiet" href="{{ route('mentor.peserta.show',['user'=>$leave->user_id,'tanggal'=>$leave->tanggal->toDateString()]) }}">Tinjau</a></div>@empty<p class="help">Tidak ada pengajuan yang menunggu.</p>@endforelse</div>
<h3>Laporan menunggu validasi ({{ $pendingLogsTotal }})</h3>
<div class="stack-sm" style="margin-top:10px">@forelse($pendingLogs as $log)<div class="actions" style="justify-content:space-between"><span>{{ $log->user->name }} <span class="muted small">- {{ $log->tanggal->format('d M Y') }}</span></span><a class="button quiet" href="{{ route('mentor.peserta.show',['user'=>$log->user_id,'tanggal'=>$log->tanggal->toDateString()]) }}">Tinjau</a></div>@empty<p class="help">Semua laporan sudah ditinjau.</p>@endforelse</div></section>
<section class="pane panel"><div class="section-heading"><div><h2>Belum absen hari ini</h2><p>Peserta bimbingan tanpa catatan kehadiran.</p></div></div>
@forelse($notYet as $student)<div class="actions" style="justify-content:space-between;margin-bottom:8px"><span>{{ $student->name }}</span><a class="button quiet" href="{{ route('mentor.peserta.show',$student) }}">Lihat</a></div>@empty<x-empty title="Semua peserta sudah tercatat" icon="circle-check">Tidak ada peserta yang belum absen hari ini.</x-empty>@endforelse</section></div>
@endsection
