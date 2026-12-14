@extends('layouts.app')
@section('title', 'Progres peserta')
@section('content')
<a class="button quiet" style="padding-left:0;margin-bottom:18px" href="{{ route('mentor.progress') }}"><x-icon name="arrow-left"/>Kembali ke rekap progres</a>
<div class="page-heading"><div><p class="eyebrow">Progres peserta</p><h1>{{ $participant->name }}</h1><p>{{ $participant->email }}</p></div><div class="actions"><a class="button secondary" href="{{ route('mentor.peserta.show', $participant) }}">Detail harian</a><a class="button secondary" href="{{ route('mentor.tasks.index', ['peserta' => $participant->id]) }}">Tugas peserta</a></div></div>
@include('progress._detail', ['summary' => $summary, 'weeks' => $weeks, 'filterAction' => route('mentor.progress.show', $participant)])
@endsection
