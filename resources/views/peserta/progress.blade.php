@extends('layouts.app')
@section('title', 'Progres')
@section('content')
<div class="page-heading"><div><p class="eyebrow">Perkembangan PKL</p><h1>Progres saya</h1><p>Rekap kehadiran, laporan harian, dan tugasmu.</p></div></div>
@include('progress._detail', ['summary' => $summary, 'weeks' => $weeks, 'filterAction' => route('peserta.progress')])
@endsection
