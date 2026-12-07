@extends('layouts.app')

@section('title', 'Laporan Harian PKL — Sistem Absensi PKL')

@section('content')
@php
    $nowWib = \Carbon\Carbon::now('Asia/Jakarta');
    $todayCarbon = \Carbon\Carbon::parse($today, 'Asia/Jakarta');

    $logBadge = static function (?string $status): array {
        return match ($status) {
            'approved', 'disetujui' => ['label' => 'Disetujui Mentor', 'class' => 'bg-emerald-100 text-emerald-700 border-emerald-200'],
            'revision', 'revisi' => ['label' => 'Perlu Revisi', 'class' => 'bg-rose-100 text-rose-700 border-rose-200'],
            'submitted' => ['label' => 'Menunggu Validasi', 'class' => 'bg-amber-100 text-amber-800 border-amber-200'],
            default => ['label' => 'Belum Diisi', 'class' => 'bg-slate-100 text-slate-600 border-slate-200'],
        };
    };

    $isApproved = $todayLog && in_array($todayLog->status_validasi, ['approved', 'disetujui'], true);
    $todayBadge = $logBadge($todayLog?->status_validasi);
@endphp

{{-- Header & Batas Waktu 00:00 WIB --}}
<div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">Laporan Harian PKL</h1>
        <p class="mt-0.5 text-sm text-slate-500">
            {{ $todayCarbon->translatedFormat('l, d F Y') }} &middot; Catat ringkasan aktivitas dan kendala hari ini.
        </p>
    </div>

    <div class="inline-flex items-center gap-3 self-start sm:self-auto rounded-xl border border-amber-200 bg-amber-50 px-4 py-2.5 text-amber-900 shadow-xs">
        <svg class="h-5 w-5 shrink-0 text-amber-600" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
        </svg>
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-wide text-amber-700">Batas Tutup Hari Ini: 00:00 WIB</p>
            <p class="text-sm font-bold tabular-nums"
               data-wib-countdown
               data-server-time="{{ $nowWib->toIso8601String() }}">
                Menghitung sisa waktu...
            </p>
        </div>
    </div>
</div>

{{-- Form Isi Laporan Hari Ini --}}
<section class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6 shadow-xs space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <h2 class="text-base sm:text-lg font-semibold text-slate-900">
                Laporan Tanggal {{ $todayCarbon->translatedFormat('d M Y') }}
            </h2>
            <p class="text-xs text-slate-500 mt-0.5">
                Pengisian atau pembaruan laporan ditutup otomatis pukul <span class="font-semibold text-slate-700">00:00 WIB</span>.
            </p>
        </div>

        <span class="inline-flex items-center rounded-full border px-3 py-1 text-xs font-semibold {{ $todayBadge['class'] }}">
            {{ $todayBadge['label'] }}
        </span>
    </div>

    @if($todayLog && $todayLog->catatan_mentor)
        <div class="rounded-xl border {{ in_array($todayLog->status_validasi, ['revision', 'revisi'], true) ? 'border-rose-200 bg-rose-50 text-rose-800' : 'border-slate-200 bg-slate-50 text-slate-700' }} px-4 py-3 text-xs sm:text-sm">
            <span class="font-semibold">Catatan Mentor:</span> {{ $todayLog->catatan_mentor }}
        </div>
    @endif

    @if($isApproved)
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            Laporan harian hari ini sudah disetujui oleh mentor dan tidak dapat diubah lagi.
        </div>

        <div class="space-y-3 rounded-xl bg-slate-50 p-4 border border-slate-200/80 text-sm">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Kegiatan Hari Ini</p>
                <p class="mt-1 whitespace-pre-line text-slate-800">{{ $todayLog->kegiatan }}</p>
            </div>
            @if($todayLog->kendala)
                <div class="border-t border-slate-200 pt-3">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Kendala</p>
                    <p class="mt-1 whitespace-pre-line text-slate-700">{{ $todayLog->kendala }}</p>
                </div>
            @endif
        </div>
    @else
        <form method="POST" action="{{ route('peserta.daily-logs.store') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="tanggal" value="{{ $today }}">

            <div>
                <label for="kegiatan" class="block text-sm font-semibold text-slate-700 mb-1.5">
                    Kegiatan Hari Ini <span class="text-rose-500">*</span>
                    <span class="font-normal text-xs text-slate-400">(minimal 10 karakter)</span>
                </label>
                <textarea id="kegiatan"
                          name="kegiatan"
                          rows="5"
                          required
                          minlength="10"
                          maxlength="5000"
                          placeholder="Jelaskan tugas atau aktivitas PKL yang Anda kerjakan hari ini..."
                          class="w-full rounded-xl border px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 {{ $errors->has('kegiatan') ? 'border-rose-400' : 'border-slate-300' }}">{{ old('kegiatan', $todayLog?->kegiatan) }}</textarea>
                @error('kegiatan')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="kendala" class="block text-sm font-semibold text-slate-700 mb-1.5">
                    Kendala / Catatan Tambahan <span class="font-normal text-xs text-slate-400">(opsional)</span>
                </label>
                <textarea id="kendala"
                          name="kendala"
                          rows="3"
                          maxlength="2000"
                          placeholder="Tuliskan kendala yang dihadapi jika ada..."
                          class="w-full rounded-xl border px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 {{ $errors->has('kendala') ? 'border-rose-400' : 'border-slate-300' }}">{{ old('kendala', $todayLog?->kendala) }}</textarea>
                @error('kendala')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-1">
                <p class="text-xs text-slate-500">
                    @if($todayLog?->submitted_at)
                        Terakhir dikirim: <span class="font-medium text-slate-700">{{ $todayLog->submitted_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</span>
                    @else
                        Pastikan laporan dikirim sebelum pukul 00:00 WIB.
                    @endif
                </p>

                <button type="submit"
                        class="w-full sm:w-auto rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-xs hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition cursor-pointer">
                    {{ $todayLog ? 'Perbarui Laporan Hari Ini' : 'Simpan Laporan Harian' }}
                </button>
            </div>
        </form>
    @endif
</section>

{{-- Daftar Laporan Sebelumnya --}}
<section class="rounded-2xl border border-slate-200 bg-white shadow-xs overflow-hidden">
    <div class="px-5 py-4 sm:px-6 border-b border-slate-200 flex items-center justify-between gap-2">
        <div>
            <h2 class="text-base sm:text-lg font-semibold text-slate-900">Riwayat Laporan Harian</h2>
            <p class="text-xs text-slate-500">Daftar laporan yang pernah Anda kirim beserta status validasi mentor.</p>
        </div>
        <a href="{{ route('peserta.attendance') }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700">
            &larr; Kembali ke Absensi
        </a>
    </div>

    @if($logs->isEmpty())
        <div class="px-6 py-12 text-center text-sm text-slate-500">
            Belum ada laporan harian yang dikirim.
        </div>
    @else
        <div class="divide-y divide-slate-200">
            @foreach($logs as $log)
                @php $badge = $logBadge($log->status_validasi); @endphp
                <article class="p-5 sm:px-6 space-y-2.5 hover:bg-slate-50/50">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="text-sm font-semibold text-slate-900">
                                {{ $log->tanggal->translatedFormat('l, d M Y') }}
                            </h3>
                            @if($log->submitted_at)
                                <span class="text-xs text-slate-400">
                                    Dikirim {{ $log->submitted_at->timezone('Asia/Jakarta')->format('H:i') }} WIB
                                </span>
                            @endif
                        </div>

                        <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $badge['class'] }}">
                            {{ $badge['label'] }}
                        </span>
                    </div>

                    <p class="text-sm text-slate-700 whitespace-pre-line">{{ $log->kegiatan }}</p>

                    @if($log->kendala)
                        <div class="rounded-xl bg-slate-50 px-3.5 py-2.5 text-xs sm:text-sm text-slate-600 border border-slate-200/80">
                            <span class="font-semibold text-slate-700">Kendala:</span> {{ $log->kendala }}
                        </div>
                    @endif

                    @if($log->catatan_mentor)
                        <div class="rounded-xl px-3.5 py-2.5 text-xs sm:text-sm border {{ in_array($log->status_validasi, ['revision', 'revisi'], true) ? 'bg-rose-50 border-rose-200 text-rose-800' : 'bg-indigo-50/60 border-indigo-200 text-indigo-900' }}">
                            <span class="font-semibold">Catatan Mentor:</span> {{ $log->catatan_mentor }}
                        </div>
                    @endif
                </article>
            @endforeach
        </div>

        @if($logs->hasPages())
            <div class="border-t border-slate-200 px-5 py-3.5">
                {{ $logs->links() }}
            </div>
        @endif
    @endif
</section>
@endsection
