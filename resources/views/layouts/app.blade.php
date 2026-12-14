<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="csrf-token" content="{{ csrf_token() }}"><title>@yield('title', 'Dashboard') - Absensi PKL</title>@vite(['resources/css/app.css','resources/js/app.js'])</head>
<body><a href="#main" class="skip">Lewati ke konten utama</a>
<div class="mobile-overlay" data-mobile-overlay></div>
<aside class="sidebar" id="navigation" aria-label="Navigasi utama">
<a class="brand" href="/"><span class="brand-mark"><x-icon name="logs"/></span>Absensi PKL</a>
<p class="nav-label">Ruang kerja</p><nav class="nav">
@if(auth()->user()->must_change_password)
@elseif(auth()->user()->isMentor())
<a href="{{ route('mentor.dashboard') }}" @if(request()->routeIs('mentor.dashboard')) aria-current="page" @endif><x-icon name="house"/>Dashboard</a>
<a href="{{ route('mentor.monitoring') }}" @if(request()->routeIs('mentor.monitoring','mentor.peserta.*')) aria-current="page" @endif><x-icon name="layout-dashboard"/>Monitoring</a>
<a href="{{ route('mentor.tasks.index') }}" @if(request()->routeIs('mentor.tasks.*')) aria-current="page" @endif><x-icon name="clipboard-list"/>Tugas</a>
<a href="{{ route('mentor.materials.index') }}" @if(request()->routeIs('mentor.materials.*')) aria-current="page" @endif><x-icon name="book-open"/>Materi belajar</a>
<a href="{{ route('mentor.progress') }}" @if(request()->routeIs('mentor.progress*')) aria-current="page" @endif><x-icon name="trending-up"/>Progres</a>
@else
<a href="{{ route('peserta.dashboard') }}" @if(request()->routeIs('peserta.dashboard')) aria-current="page" @endif><x-icon name="house"/>Dashboard</a>
<a href="{{ route('peserta.attendance') }}" @if(request()->routeIs('peserta.attendance')) aria-current="page" @endif><x-icon name="calendar-check-2"/>Absensi</a>
<a href="{{ route('peserta.daily-logs') }}" @if(request()->routeIs('peserta.daily-logs')) aria-current="page" @endif><x-icon name="notebook-pen"/>Laporan harian</a>
<a href="{{ route('peserta.tasks.index') }}" @if(request()->routeIs('peserta.tasks.*')) aria-current="page" @endif><x-icon name="clipboard-list"/>Tugas</a>
<a href="{{ route('peserta.materials.index') }}" @if(request()->routeIs('peserta.materials.*')) aria-current="page" @endif><x-icon name="book-open"/>Materi belajar</a>
<a href="{{ route('peserta.progress') }}" @if(request()->routeIs('peserta.progress')) aria-current="page" @endif><x-icon name="trending-up"/>Progres</a>
@endif
<a href="{{ route('profile.edit') }}" @if(request()->routeIs('profile.*')) aria-current="page" @endif><x-icon name="user-round"/>Profil & akun</a>
@can('manage-notifications')<a href="{{ route('mentor.notifications') }}" @if(request()->routeIs('mentor.notifications*')) aria-current="page" @endif><x-icon name="bell"/>Notifikasi</a>@endcan
</nav>
<div class="sidebar-bottom"><div class="identity"><span class="avatar">{{ mb_strtoupper(mb_substr(auth()->user()->name,0,2)) }}</span><div style="min-width:0"><p class="truncate small">{{ auth()->user()->name }}</p><p class="muted small">{{ auth()->user()->isMentor() ? 'Mentor pembimbing' : 'Peserta PKL' }}</p></div></div><form method="POST" action="{{ route('logout') }}">@csrf<button class="quiet"><x-icon name="log-out"/>Keluar</button></form></div>
</aside>
<div class="shell"><header class="topbar"><div class="crumb"><button type="button" class="quiet mobile-menu" data-mobile-menu-toggle aria-controls="navigation" aria-expanded="false" aria-label="Buka navigasi"><x-icon name="menu"/></button><span>Ruang kerja</span><x-icon name="chevron-right"/><span>@yield('title', 'Dashboard')</span></div><span>{{ now('Asia/Jakarta')->translatedFormat('d M Y') }} - WIB</span></header>
<main class="main" id="main"><x-feedback/>@yield('content')<footer class="footer">Absensi PKL - Waktu mengikuti Asia/Jakarta (WIB) - <a href="{{ route('guide') }}">Panduan</a> - <a href="{{ route('privacy') }}">Privasi</a></footer></main></div>
</body></html>
