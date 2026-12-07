<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sistem Absensi & Laporan Harian PKL')</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="min-h-full flex flex-col font-sans text-slate-800 antialiased">
    @php
        $user = auth()->user();
        $isMentor = $user?->role === 'mentor';
        $isPeserta = $user?->role === 'peserta';
        $homeRoute = $isMentor ? route('mentor.monitoring') : ($isPeserta ? route('peserta.attendance') : route('login'));
    @endphp

    <header class="sticky top-0 z-40 border-b border-slate-200 bg-white/95 backdrop-blur">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex h-16 items-center justify-between gap-4">
                {{-- Brand --}}
                <div class="flex items-center gap-6">
                    <a href="{{ $homeRoute }}" class="flex items-center gap-2.5 group">
                        <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-600 text-white shadow-sm group-hover:bg-indigo-700 transition">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                            </svg>
                        </span>
                        <div class="leading-tight">
                            <span class="block text-sm font-bold tracking-tight text-slate-900">Absensi PKL</span>
                            <span class="block text-[11px] font-medium text-slate-500">Logbook & Monitoring</span>
                        </div>
                    </a>

                    {{-- Desktop Nav --}}
                    @auth
                        <nav class="hidden md:flex items-center gap-1" aria-label="Navigasi utama">
                            @if($isPeserta)
                                <a href="{{ route('peserta.attendance') }}"
                                   class="rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('peserta.attendance') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                                    Absensi
                                </a>
                                <a href="{{ route('peserta.daily-logs') }}"
                                   class="rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('peserta.daily-logs*') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                                    Laporan Harian
                                </a>
                            @endif

                            @if($isMentor)
                                <a href="{{ route('mentor.monitoring') }}"
                                   class="rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs('mentor.monitoring') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                                    Monitoring Harian
                                </a>
                            @endif
                        </nav>
                    @endauth
                </div>

                {{-- Desktop User & Logout --}}
                @auth
                    <div class="hidden md:flex items-center gap-3">
                        <div class="flex items-center gap-2.5 rounded-full border border-slate-200 bg-slate-50 py-1 pl-3 pr-2">
                            <div class="text-right leading-tight">
                                <p class="text-xs font-semibold text-slate-800">{{ $user->name }}</p>
                                <p class="text-[11px] text-slate-500">{{ $user->email }}</p>
                            </div>
                            <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-semibold uppercase tracking-wide {{ $isMentor ? 'bg-indigo-100 text-indigo-700' : 'bg-emerald-100 text-emerald-700' }}">
                                {{ $user->role }}
                            </span>
                        </div>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit"
                                    class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 shadow-xs hover:bg-rose-50 hover:border-rose-200 hover:text-rose-700 transition cursor-pointer">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9" />
                                </svg>
                                Keluar
                            </button>
                        </form>
                    </div>

                    {{-- Mobile Hamburger --}}
                    <button type="button"
                            data-mobile-menu-toggle
                            aria-expanded="false"
                            aria-label="Buka menu navigasi"
                            class="md:hidden inline-flex items-center justify-center rounded-lg border border-slate-200 p-2 text-slate-600 hover:bg-slate-100 hover:text-slate-900">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                        </svg>
                    </button>
                @endauth
            </div>
        </div>

        {{-- Mobile Menu Drawer --}}
        @auth
            <div data-mobile-menu class="hidden md:hidden border-t border-slate-200 bg-white px-4 py-3 space-y-2">
                <div class="flex items-center justify-between rounded-xl bg-slate-50 px-3 py-2.5 border border-slate-200/80">
                    <div>
                        <p class="text-sm font-semibold text-slate-900">{{ $user->name }}</p>
                        <p class="text-xs text-slate-500">{{ $user->email }}</p>
                    </div>
                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold uppercase {{ $isMentor ? 'bg-indigo-100 text-indigo-700' : 'bg-emerald-100 text-emerald-700' }}">
                        {{ $user->role }}
                    </span>
                </div>

                <nav class="space-y-1" aria-label="Navigasi mobile">
                    @if($isPeserta)
                        <a href="{{ route('peserta.attendance') }}"
                           class="block rounded-lg px-3 py-2.5 text-sm font-medium {{ request()->routeIs('peserta.attendance') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-700 hover:bg-slate-100' }}">
                            Absensi Harian
                        </a>
                        <a href="{{ route('peserta.daily-logs') }}"
                           class="block rounded-lg px-3 py-2.5 text-sm font-medium {{ request()->routeIs('peserta.daily-logs*') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-700 hover:bg-slate-100' }}">
                            Laporan Harian
                        </a>
                    @endif

                    @if($isMentor)
                        <a href="{{ route('mentor.monitoring') }}"
                           class="block rounded-lg px-3 py-2.5 text-sm font-medium {{ request()->routeIs('mentor.monitoring') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-700 hover:bg-slate-100' }}">
                            Monitoring Harian
                        </a>
                    @endif
                </nav>

                <form method="POST" action="{{ route('logout') }}" class="pt-1">
                    @csrf
                    <button type="submit"
                            class="w-full flex items-center justify-center gap-2 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2.5 text-sm font-semibold text-rose-700 hover:bg-rose-100 transition">
                        Keluar dari Akun
                    </button>
                </form>
            </div>
        @endauth
    </header>

    <main class="flex-1">
        <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8 space-y-5">
            {{-- Flash Messages --}}
            @if(session('success'))
                <div data-alert class="flex items-start justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 shadow-xs" role="alert">
                    <div class="flex items-start gap-2.5">
                        <svg class="h-5 w-5 shrink-0 text-emerald-600 mt-0.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                        </svg>
                        <p class="font-medium">{{ session('success') }}</p>
                    </div>
                    <button type="button" data-dismiss-alert class="rounded-md p-1 text-emerald-600 hover:bg-emerald-100" aria-label="Tutup pemberitahuan">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                    </button>
                </div>
            @endif

            @if(session('error'))
                <div data-alert class="flex items-start justify-between gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 shadow-xs" role="alert">
                    <div class="flex items-start gap-2.5">
                        <svg class="h-5 w-5 shrink-0 text-rose-600 mt-0.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                        </svg>
                        <p class="font-medium">{{ session('error') }}</p>
                    </div>
                    <button type="button" data-dismiss-alert class="rounded-md p-1 text-rose-600 hover:bg-rose-100" aria-label="Tutup pemberitahuan">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                    </button>
                </div>
            @endif

            @if(session('warning'))
                <div data-alert class="flex items-start justify-between gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 shadow-xs" role="alert">
                    <div class="flex items-start gap-2.5">
                        <svg class="h-5 w-5 shrink-0 text-amber-600 mt-0.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                        </svg>
                        <p class="font-medium">{{ session('warning') }}</p>
                    </div>
                    <button type="button" data-dismiss-alert class="rounded-md p-1 text-amber-600 hover:bg-amber-100" aria-label="Tutup pemberitahuan">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                    </button>
                </div>
            @endif

            @if(session('status'))
                <div data-alert class="flex items-start justify-between gap-3 rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-800 shadow-xs" role="status">
                    <p class="font-medium">{{ session('status') }}</p>
                    <button type="button" data-dismiss-alert class="rounded-md p-1 text-sky-600 hover:bg-sky-100" aria-label="Tutup pemberitahuan">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                    </button>
                </div>
            @endif

            {{-- Validation Errors Summary --}}
            @if($errors->any())
                <div data-alert class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 shadow-xs" role="alert">
                    <div class="flex items-center justify-between gap-2">
                        <p class="font-semibold">Terdapat kesalahan pada isian form:</p>
                        <button type="button" data-dismiss-alert class="rounded-md p-1 text-rose-600 hover:bg-rose-100" aria-label="Tutup error">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                        </button>
                    </div>
                    <ul class="mt-1.5 list-disc list-inside space-y-0.5 text-xs sm:text-sm">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </div>
    </main>

    <footer class="border-t border-slate-200 bg-white mt-auto">
        <div class="mx-auto max-w-7xl px-4 py-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-slate-500">
            <p>&copy; {{ now('Asia/Jakarta')->year }} Sistem Absensi & Laporan Harian PKL</p>
            <p>Zona Waktu: <span class="font-medium text-slate-700">Asia/Jakarta (WIB)</span></p>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
