@extends('layouts.app')

@section('title', 'Absensi Peserta — Sistem Absensi PKL')

@section('content')
@php
    $user = auth()->user();
    $nowWib = \Carbon\Carbon::now('Asia/Jakarta');
    $todayDate = $nowWib->toDateString();

    $formatDurasi = static function (?int $menit): string {
        if ($menit === null) {
            return '-';
        }
        $jam = intdiv($menit, 60);
        $sisa = $menit % 60;
        if ($jam > 0 && $sisa > 0) {
            return "{$jam} jam {$sisa} mnt";
        }
        if ($jam > 0) {
            return "{$jam} jam";
        }
        return "{$sisa} mnt";
    };

    $statusBadge = static function (?string $status): array {
        return match ($status) {
            'tepat_waktu', 'hadir' => ['label' => 'Tepat Waktu', 'class' => 'bg-emerald-100 text-emerald-700 border-emerald-200'],
            'terlambat' => ['label' => 'Terlambat', 'class' => 'bg-amber-100 text-amber-800 border-amber-200'],
            'izin' => ['label' => 'Izin', 'class' => 'bg-sky-100 text-sky-700 border-sky-200'],
            'sakit' => ['label' => 'Sakit', 'class' => 'bg-purple-100 text-purple-700 border-purple-200'],
            'alpha' => ['label' => 'Alpha', 'class' => 'bg-rose-100 text-rose-700 border-rose-200'],
            default => ['label' => 'Belum Absen', 'class' => 'bg-slate-100 text-slate-600 border-slate-200'],
        };
    };

    $izinBadge = static function (?string $statusIzin): array {
        return match ($statusIzin) {
            'approved', 'disetujui' => ['label' => 'Disetujui', 'class' => 'bg-emerald-100 text-emerald-700'],
            'rejected', 'ditolak' => ['label' => 'Ditolak', 'class' => 'bg-rose-100 text-rose-700'],
            'pending' => ['label' => 'Menunggu Persetujuan', 'class' => 'bg-amber-100 text-amber-800'],
            default => ['label' => '-', 'class' => 'bg-slate-100 text-slate-600'],
        };
    };

    $logBadge = static function (?string $statusValidasi): array {
        return match ($statusValidasi) {
            'approved', 'disetujui' => ['label' => 'Disetujui', 'class' => 'bg-emerald-100 text-emerald-700'],
            'revision', 'revisi' => ['label' => 'Perlu Revisi', 'class' => 'bg-rose-100 text-rose-700'],
            'submitted' => ['label' => 'Menunggu Validasi', 'class' => 'bg-amber-100 text-amber-800'],
            default => ['label' => 'Belum Diisi', 'class' => 'bg-slate-100 text-slate-600'],
        };
    };

    $hasClockIn = (bool) ($todayAttendance?->clock_in);
    $hasClockOut = (bool) ($todayAttendance?->clock_out);
    $isApprovedLeave = $todayAttendance
        && in_array($todayAttendance->status, ['izin', 'sakit'], true)
        && in_array($todayAttendance->status_izin, ['approved', 'disetujui'], true);

    $canClockIn = ! $hasClockIn && ! $isApprovedLeave;
    $canClockOut = $hasClockIn && ! $hasClockOut;

    $todayStatusInfo = $statusBadge($todayAttendance?->status);

    // Kelengkapan laporan dihitung dari riwayat yang ditampilkan saat ini
    $historyItems = $history->getCollection();
    $laporanTerisiDiRiwayat = $historyItems->filter(fn ($row) => $row->dailyLog !== null)->count();
    $totalRiwayatTampil = $historyItems->count();
@endphp

{{-- Header & Jam Server --}}
<div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">Absensi Harian PKL</h1>
        <p class="mt-0.5 text-sm text-slate-500">
            {{ $nowWib->translatedFormat('l, d F Y') }} &middot; Halo, <span class="font-medium text-slate-700">{{ $user->name }}</span>
        </p>
    </div>

    <div class="inline-flex items-center gap-3 self-start sm:self-auto rounded-xl border border-slate-200 bg-white px-4 py-2.5 shadow-xs">
        <span class="h-2.5 w-2.5 rounded-full bg-emerald-500 animate-pulse" aria-hidden="true"></span>
        <div>
            <p class="text-[11px] font-medium uppercase tracking-wide text-slate-400">Waktu Server</p>
            <p class="text-base font-bold tabular-nums text-slate-900"
               data-wib-clock
               data-server-time="{{ $nowWib->toIso8601String() }}">
                {{ $nowWib->format('H:i:s') }} WIB
            </p>
        </div>
    </div>
</div>

{{-- Kartu Ringkasan --}}
<section aria-label="Ringkasan absensi" class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
        <p class="text-xs font-medium text-slate-500">Hadir Tepat Waktu</p>
        <p class="mt-2 text-2xl font-bold tabular-nums text-emerald-600">{{ $summary['tepat_waktu'] ?? 0 }}</p>
        <p class="mt-1 text-[11px] text-slate-400">Total hari tepat waktu</p>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
        <p class="text-xs font-medium text-slate-500">Terlambat</p>
        <p class="mt-2 text-2xl font-bold tabular-nums text-amber-600">{{ $summary['terlambat'] ?? 0 }}</p>
        <p class="mt-1 text-[11px] text-slate-400">Melebihi toleransi {{ $user->toleransi_menit }} mnt</p>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
        <p class="text-xs font-medium text-slate-500">Izin / Sakit</p>
        <p class="mt-2 text-2xl font-bold tabular-nums text-sky-600">{{ $summary['izin_sakit'] ?? 0 }}</p>
        <p class="mt-1 text-[11px] text-slate-400">Total pengajuan tercatat</p>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
        <p class="text-xs font-medium text-slate-500">Kelengkapan Laporan</p>
        <p class="mt-2 text-2xl font-bold tabular-nums text-indigo-600">
            {{ $summary['laporan_terisi'] ?? $laporanTerisiDiRiwayat }}
        </p>
        <p class="mt-1 text-[11px] text-slate-400">Total laporan harian terkirim</p>
    </div>
</section>

{{-- Panel Utama: Status & Aksi Clock-In/Out + Form Izin/Sakit --}}
<div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
    {{-- Kolom Kiri: Status Hari Ini & Tombol Clock-In / Clock-Out --}}
    <section class="lg:col-span-7 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6 shadow-xs space-y-5">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-base sm:text-lg font-semibold text-slate-900">Kehadiran Hari Ini</h2>
                <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                    Jadwal standar: <span class="font-medium text-slate-700">{{ substr($user->jam_masuk_standar ?? '08:00:00', 0, 5) }} – {{ substr($user->jam_pulang_standar ?? '17:00:00', 0, 5) }} WIB</span>
                    (toleransi {{ $user->toleransi_menit ?? 15 }} menit)
                </p>
            </div>
            <span class="inline-flex items-center rounded-full border px-3 py-1 text-xs font-semibold {{ $todayStatusInfo['class'] }}">
                {{ $todayStatusInfo['label'] }}
            </span>
        </div>

        {{-- Detail Metrik Hari Ini --}}
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 rounded-xl bg-slate-50 p-3.5 border border-slate-200/80">
            <div>
                <p class="text-[11px] font-medium text-slate-500">Clock-In</p>
                <p class="mt-1 text-base font-bold tabular-nums text-slate-900">
                    {{ $todayAttendance?->clock_in ? substr($todayAttendance->clock_in, 0, 5) . ' WIB' : '—' }}
                </p>
            </div>
            <div>
                <p class="text-[11px] font-medium text-slate-500">Clock-Out</p>
                <p class="mt-1 text-base font-bold tabular-nums text-slate-900">
                    {{ $todayAttendance?->clock_out ? substr($todayAttendance->clock_out, 0, 5) . ' WIB' : '—' }}
                </p>
            </div>
            <div>
                <p class="text-[11px] font-medium text-slate-500">Selisih Terlambat</p>
                <p class="mt-1 text-base font-bold tabular-nums {{ ($todayAttendance?->menit_terlambat ?? 0) > 0 ? 'text-amber-600' : 'text-slate-900' }}">
                    @if($todayAttendance && $todayAttendance->status === 'terlambat')
                        +{{ $todayAttendance->menit_terlambat }} mnt
                    @elseif($todayAttendance && $todayAttendance->clock_in)
                        0 mnt
                    @else
                        —
                    @endif
                </p>
            </div>
            <div>
                <p class="text-[11px] font-medium text-slate-500">Durasi Kerja</p>
                <p class="mt-1 text-base font-bold tabular-nums text-slate-900">
                    {{ $todayAttendance?->durasi_kerja_menit !== null ? $formatDurasi($todayAttendance->durasi_kerja_menit) : '—' }}
                </p>
            </div>
        </div>

        {{-- Status Pengajuan Izin/Sakit Hari Ini (Jika Ada) --}}
        @if($todayAttendance && in_array($todayAttendance->status, ['izin', 'sakit'], true))
            @php $todayIzinInfo = $izinBadge($todayAttendance->status_izin); @endphp
            <div class="rounded-xl border border-sky-200 bg-sky-50/70 p-4 space-y-2">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="text-sm font-semibold text-slate-900">
                        Pengajuan {{ strtoupper($todayAttendance->status) }} Hari Ini
                    </p>
                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $todayIzinInfo['class'] }}">
                        {{ $todayIzinInfo['label'] }}
                    </span>
                </div>
                @if($todayAttendance->keterangan_izin)
                    <p class="text-xs sm:text-sm text-slate-700">{{ $todayAttendance->keterangan_izin }}</p>
                @endif
                @if($todayAttendance->catatan_mentor)
                    <p class="text-xs text-slate-600 bg-white/80 rounded-lg px-3 py-2 border border-sky-200/80">
                        <span class="font-semibold">Catatan Mentor:</span> {{ $todayAttendance->catatan_mentor }}
                    </p>
                @endif
                @if($todayAttendance->bukti_izin_path)
                    <div>
                        <a href="{{ \Illuminate\Support\Facades\Storage::url($todayAttendance->bukti_izin_path) }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="inline-flex items-center gap-1.5 text-xs font-semibold text-indigo-600 hover:text-indigo-700 underline">
                            Lihat Lampiran Bukti
                        </a>
                    </div>
                @endif
            </div>
        @endif

        {{-- Tombol Aksi Clock-In & Clock-Out --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
            <form method="POST" action="{{ route('peserta.clock-in') }}">
                @csrf
                <button type="submit"
                        @disabled(!$canClockIn)
                        class="w-full flex items-center justify-center gap-2 rounded-xl px-4 py-3.5 text-sm font-semibold shadow-xs transition {{ $canClockIn ? 'bg-emerald-600 text-white hover:bg-emerald-700 cursor-pointer' : 'bg-slate-100 text-slate-400 cursor-not-allowed border border-slate-200' }}">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15M12 9l-3 3m0 0 3 3m-3-3h12.75" />
                    </svg>
                    {{ $hasClockIn ? 'Sudah Clock-In' : 'Clock-In Sekarang' }}
                </button>
            </form>

            <form method="POST" action="{{ route('peserta.clock-out') }}">
                @csrf
                <button type="submit"
                        @disabled(!$canClockOut)
                        class="w-full flex items-center justify-center gap-2 rounded-xl px-4 py-3.5 text-sm font-semibold shadow-xs transition {{ $canClockOut ? 'bg-indigo-600 text-white hover:bg-indigo-700 cursor-pointer' : 'bg-slate-100 text-slate-400 cursor-not-allowed border border-slate-200' }}">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 9V5.25A2.25 2.25 0 0 1 10.5 3h6a2.25 2.25 0 0 1 2.25 2.25v13.5A2.25 2.25 0 0 1 16.5 21h-6a2.25 2.25 0 0 1-2.25-2.25V15m-3 0-3-3m0 0 3-3m-3 3H15" />
                    </svg>
                    {{ $hasClockOut ? 'Sudah Clock-Out' : 'Clock-Out Sekarang' }}
                </button>
            </form>
        </div>

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-t border-slate-100 pt-4 text-xs text-slate-500">
            <p>Waktu pencatatan diambil otomatis dari server (tanpa kamera/GPS).</p>
            <a href="{{ route('peserta.daily-logs') }}" class="inline-flex items-center gap-1 font-semibold text-indigo-600 hover:text-indigo-700">
                Isi Laporan Harian &rarr;
            </a>
        </div>
    </section>

    {{-- Kolom Kanan: Form Pengajuan Izin / Sakit --}}
    <section class="lg:col-span-5 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6 shadow-xs space-y-4">
        <div>
            <h2 class="text-base sm:text-lg font-semibold text-slate-900">Pengajuan Izin / Sakit</h2>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">Ajukan ketidakhadiran beserta keterangan dan lampiran pendukung.</p>
        </div>

        <form method="POST" action="{{ route('peserta.leave') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="leave_tanggal" class="block text-xs font-semibold text-slate-700 mb-1">Tanggal</label>
                    <input id="leave_tanggal"
                           type="date"
                           name="tanggal"
                           value="{{ old('tanggal', $todayDate) }}"
                           required
                           class="w-full rounded-xl border px-3 py-2 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 {{ $errors->has('tanggal') ? 'border-rose-400' : 'border-slate-300' }}">
                    @error('tanggal')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="leave_jenis" class="block text-xs font-semibold text-slate-700 mb-1">Jenis</label>
                    <select id="leave_jenis"
                            name="jenis"
                            required
                            class="w-full rounded-xl border px-3 py-2 text-sm text-slate-900 bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 {{ $errors->has('jenis') ? 'border-rose-400' : 'border-slate-300' }}">
                        <option value="izin" @selected(old('jenis') === 'izin')>Izin</option>
                        <option value="sakit" @selected(old('jenis') === 'sakit')>Sakit</option>
                    </select>
                    @error('jenis')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div>
                <label for="leave_keterangan" class="block text-xs font-semibold text-slate-700 mb-1">Keterangan</label>
                <textarea id="leave_keterangan"
                          name="keterangan"
                          rows="3"
                          required
                          maxlength="1000"
                          placeholder="Tuliskan alasan izin atau sakit secara jelas..."
                          class="w-full rounded-xl border px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 {{ $errors->has('keterangan') ? 'border-rose-400' : 'border-slate-300' }}">{{ old('keterangan') }}</textarea>
                @error('keterangan')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="leave_bukti" class="block text-xs font-semibold text-slate-700 mb-1">
                    Lampiran Bukti <span class="font-normal text-slate-400">(opsional, JPG/PNG/PDF maks. 4MB)</span>
                </label>
                <input id="leave_bukti"
                       type="file"
                       name="bukti"
                       accept=".jpg,.jpeg,.png,.pdf"
                       class="block w-full text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-indigo-700 hover:file:bg-indigo-100 cursor-pointer">
                @error('bukti')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit"
                    class="w-full rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-slate-500 focus:ring-offset-2 transition cursor-pointer">
                Kirim Pengajuan
            </button>
        </form>
    </section>
</div>

{{-- Riwayat Kehadiran --}}
<section class="rounded-2xl border border-slate-200 bg-white shadow-xs overflow-hidden">
    <div class="px-5 py-4 sm:px-6 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div>
            <h2 class="text-base sm:text-lg font-semibold text-slate-900">Riwayat Kehadiran</h2>
            <p class="text-xs text-slate-500">Daftar catatan absensi, status izin, dan laporan harian Anda.</p>
        </div>
    </div>

    @if($history->isEmpty())
        <div class="px-6 py-12 text-center text-sm text-slate-500">
            Belum ada riwayat absensi yang tercatat.
        </div>
    @else
        {{-- Tampilan Mobile: Kartu --}}
        <div class="divide-y divide-slate-200 md:hidden">
            @foreach($history as $item)
                @php
                    $rowStatus = $statusBadge($item->status);
                    $rowIzin = $izinBadge($item->status_izin);
                    $rowLog = $logBadge($item->dailyLog?->status_validasi);
                @endphp
                <div class="p-4 space-y-2.5 break-words">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p class="text-sm font-semibold text-slate-900">{{ $item->tanggal->translatedFormat('d M Y') }}</p>
                            <p class="text-xs text-slate-500">{{ $item->tanggal->translatedFormat('l') }}</p>
                        </div>
                        <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $rowStatus['class'] }}">
                            {{ $rowStatus['label'] }}
                            @if($item->status === 'terlambat' && $item->menit_terlambat > 0)
                                (+{{ $item->menit_terlambat }}m)
                            @endif
                        </span>
                    </div>

                    <div class="grid grid-cols-3 gap-2 rounded-lg bg-slate-50 p-2.5 text-xs">
                        <div>
                            <span class="block text-slate-400">Masuk</span>
                            <span class="font-semibold text-slate-800">{{ $item->clock_in ? substr($item->clock_in, 0, 5) : '—' }}</span>
                        </div>
                        <div>
                            <span class="block text-slate-400">Pulang</span>
                            <span class="font-semibold text-slate-800">{{ $item->clock_out ? substr($item->clock_out, 0, 5) : '—' }}</span>
                        </div>
                        <div>
                            <span class="block text-slate-400">Durasi</span>
                            <span class="font-semibold text-slate-800">{{ $formatDurasi($item->durasi_kerja_menit) }}</span>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                        <span class="inline-flex items-center rounded-full px-2 py-0.5 font-medium {{ $rowLog['class'] }}">
                            Laporan: {{ $rowLog['label'] }}
                        </span>

                        @if(in_array($item->status, ['izin', 'sakit'], true))
                            <span class="inline-flex items-center rounded-full px-2 py-0.5 font-medium {{ $rowIzin['class'] }}">
                                Izin: {{ $rowIzin['label'] }}
                            </span>
                        @endif
                    </div>

                    @if($item->keterangan_izin)
                        <p class="text-xs text-slate-600">{{ $item->keterangan_izin }}</p>
                    @endif
                    @if($item->catatan_mentor)
                        <p class="text-xs text-slate-600 bg-slate-50 rounded-lg px-2.5 py-1.5 border border-slate-200">
                            <span class="font-semibold">Catatan mentor:</span> {{ $item->catatan_mentor }}
                        </p>
                    @endif
                    @if($item->bukti_izin_path)
                        <a href="{{ \Illuminate\Support\Facades\Storage::url($item->bukti_izin_path) }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="inline-block text-xs font-semibold text-indigo-600 underline">
                            Lihat Lampiran
                        </a>
                    @endif
                </div>
            @endforeach
        </div>

        {{-- Tampilan Desktop: Tabel --}}
        <div class="hidden md:block overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5">Tanggal</th>
                        <th class="px-4 py-3.5">Clock-In</th>
                        <th class="px-4 py-3.5">Clock-Out</th>
                        <th class="px-4 py-3.5">Status</th>
                        <th class="px-4 py-3.5">Durasi</th>
                        <th class="px-4 py-3.5">Izin / Keterangan</th>
                        <th class="px-5 py-3.5">Laporan Harian</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @foreach($history as $item)
                        @php
                            $rowStatus = $statusBadge($item->status);
                            $rowIzin = $izinBadge($item->status_izin);
                            $rowLog = $logBadge($item->dailyLog?->status_validasi);
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <p class="font-semibold text-slate-900">{{ $item->tanggal->translatedFormat('d M Y') }}</p>
                                <p class="text-xs text-slate-400">{{ $item->tanggal->translatedFormat('l') }}</p>
                            </td>
                            <td class="px-4 py-3.5 tabular-nums text-slate-700 whitespace-nowrap">
                                {{ $item->clock_in ? substr($item->clock_in, 0, 5) . ' WIB' : '—' }}
                            </td>
                            <td class="px-4 py-3.5 tabular-nums text-slate-700 whitespace-nowrap">
                                {{ $item->clock_out ? substr($item->clock_out, 0, 5) . ' WIB' : '—' }}
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $rowStatus['class'] }}">
                                    {{ $rowStatus['label'] }}
                                </span>
                                @if($item->status === 'terlambat' && $item->menit_terlambat > 0)
                                    <span class="ml-1 text-xs font-medium text-amber-700">+{{ $item->menit_terlambat }} mnt</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 tabular-nums text-slate-700 whitespace-nowrap">
                                {{ $formatDurasi($item->durasi_kerja_menit) }}
                            </td>
                            <td class="px-4 py-3.5 max-w-xs">
                                @if(in_array($item->status, ['izin', 'sakit'], true))
                                    <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-semibold {{ $rowIzin['class'] }}">
                                        {{ $rowIzin['label'] }}
                                    </span>
                                @endif
                                @if($item->keterangan_izin)
                                    <p class="mt-1 text-xs text-slate-600 line-clamp-2">{{ $item->keterangan_izin }}</p>
                                @endif
                                @if($item->catatan_mentor)
                                    <p class="mt-1 text-xs text-slate-500">
                                        <span class="font-medium text-slate-700">Catatan:</span> {{ $item->catatan_mentor }}
                                    </p>
                                @endif
                                @if($item->bukti_izin_path)
                                    <a href="{{ \Illuminate\Support\Facades\Storage::url($item->bukti_izin_path) }}"
                                       target="_blank"
                                       rel="noopener noreferrer"
                                       class="mt-1 inline-block text-xs font-semibold text-indigo-600 hover:underline">
                                        Lihat Lampiran
                                    </a>
                                @endif
                                @if(!in_array($item->status, ['izin', 'sakit'], true) && !$item->catatan_mentor)
                                    <span class="text-xs text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $rowLog['class'] }}">
                                    {{ $rowLog['label'] }}
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if($history->hasPages())
            <div class="border-t border-slate-200 px-5 py-3.5">
                {{ $history->links() }}
            </div>
        @endif
    @endif
</section>
@endsection
