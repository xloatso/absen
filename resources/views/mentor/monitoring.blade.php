@extends('layouts.app')

@section('title', 'Monitoring Mentor — Sistem Absensi PKL')

@section('content')
@php
    $todayWib = \Carbon\Carbon::now('Asia/Jakarta')->toDateString();
    $tanggalCarbon = \Carbon\Carbon::parse($tanggal, 'Asia/Jakarta');

    $hasPesertaFormErrors = $errors->hasAny([
        'name', 'email', 'password', 'phone',
        'jam_masuk_standar', 'jam_pulang_standar', 'toleransi_menit',
    ]);

    $formatDurasi = static function (?int $menit): string {
        if ($menit === null) {
            return '—';
        }
        $jam = intdiv($menit, 60);
        $sisa = $menit % 60;
        if ($jam > 0 && $sisa > 0) {
            return "{$jam}j {$sisa}m";
        }
        if ($jam > 0) {
            return "{$jam}j";
        }
        return "{$sisa}m";
    };

    $attBadge = static function (?string $status): array {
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
            'pending' => ['label' => 'Pending', 'class' => 'bg-amber-100 text-amber-800'],
            default => ['label' => 'Belum Diverifikasi', 'class' => 'bg-slate-100 text-slate-600'],
        };
    };

    $logBadge = static function (?string $statusValidasi): array {
        return match ($statusValidasi) {
            'approved', 'disetujui' => ['label' => 'Disetujui', 'class' => 'bg-emerald-100 text-emerald-700'],
            'revision', 'revisi' => ['label' => 'Revisi', 'class' => 'bg-rose-100 text-rose-700'],
            'submitted' => ['label' => 'Menunggu Validasi', 'class' => 'bg-amber-100 text-amber-800'],
            default => ['label' => 'Belum Mengisi', 'class' => 'bg-slate-100 text-slate-600'],
        };
    };

    $sudahClockIn = ($rekap['hadir'] ?? 0) + ($rekap['terlambat'] ?? 0);
@endphp

{{-- Header, Filter Tanggal & Tombol Export --}}
<div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
    <div>
        <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">Dashboard Monitoring Mentor</h1>
        <p class="mt-0.5 text-sm text-slate-500">
            Pantau kehadiran, verifikasi izin/sakit, validasi laporan harian, dan kelola peserta bimbingan.
        </p>
    </div>

    <div class="flex flex-col sm:flex-row flex-wrap items-stretch sm:items-center gap-2.5">
        <form method="GET" action="{{ route('mentor.monitoring') }}" class="flex flex-wrap items-center gap-2">
            <label for="filter_tanggal" class="sr-only">Filter Tanggal</label>
            <input id="filter_tanggal"
                   type="date"
                   name="tanggal"
                   value="{{ $tanggal }}"
                   class="min-w-0 flex-1 sm:flex-none rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
            <button type="submit"
                    class="rounded-xl bg-slate-900 px-3.5 py-2.5 text-sm font-semibold text-white hover:bg-slate-800 transition cursor-pointer">
                Terapkan
            </button>
            @if($tanggal !== $todayWib)
                <a href="{{ route('mentor.monitoring') }}"
                   class="rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    Hari Ini
                </a>
            @endif
        </form>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('mentor.export-csv', ['tanggal' => $tanggal]) }}"
               class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-xs sm:text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">
                CSV
            </a>
            <a href="{{ route('mentor.export-pdf', ['tanggal' => $tanggal]) }}"
               class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs sm:text-sm font-semibold text-rose-700 hover:bg-rose-100 transition">
                Unduh PDF
            </a>
            <a href="{{ route('mentor.export-excel', ['tanggal' => $tanggal]) }}"
               class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-xs sm:text-sm font-semibold text-emerald-700 hover:bg-emerald-100 transition">
                Unduh Excel
            </a>
        </div>
    </div>
</div>

{{-- Rekap Harian --}}
<section aria-label="Rekap monitoring {{ $tanggal }}" class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
        <p class="text-xs font-medium text-slate-500">Total Peserta</p>
        <p class="mt-1.5 text-2xl font-bold tabular-nums text-slate-900">{{ $rekap['total_peserta'] ?? 0 }}</p>
        <p class="mt-0.5 text-[11px] text-slate-400">{{ $tanggalCarbon->translatedFormat('d M Y') }}</p>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
        <p class="text-xs font-medium text-slate-500">Clock-In / Out</p>
        <p class="mt-1.5 text-2xl font-bold tabular-nums text-emerald-600">
            {{ $sudahClockIn }}<span class="text-base font-semibold text-slate-400">/{{ $rekap['sudah_clock_out'] ?? 0 }}</span>
        </p>
        <p class="mt-0.5 text-[11px] text-slate-400">Masuk / sudah pulang</p>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
        <p class="text-xs font-medium text-slate-500">Terlambat</p>
        <p class="mt-1.5 text-2xl font-bold tabular-nums text-amber-600">{{ $rekap['terlambat'] ?? 0 }}</p>
        <p class="mt-0.5 text-[11px] text-slate-400">Melebihi toleransi</p>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
        <p class="text-xs font-medium text-slate-500">Belum Absen</p>
        <p class="mt-1.5 text-2xl font-bold tabular-nums text-rose-600">{{ $rekap['belum_absen'] ?? 0 }}</p>
        <p class="mt-0.5 text-[11px] text-slate-400">Tanpa catatan hari ini</p>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
        <p class="text-xs font-medium text-slate-500">Izin / Sakit</p>
        <p class="mt-1.5 text-2xl font-bold tabular-nums text-sky-600">{{ $rekap['izin_sakit'] ?? 0 }}</p>
        <p class="mt-0.5 text-[11px] text-slate-400">Pengajuan izin/sakit</p>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
        <p class="text-xs font-medium text-slate-500">Laporan Harian</p>
        <p class="mt-1.5 text-2xl font-bold tabular-nums text-indigo-600">
            {{ $rekap['laporan_terisi'] ?? 0 }}<span class="text-base font-semibold text-slate-400">/{{ $rekap['total_peserta'] ?? 0 }}</span>
        </p>
        <p class="mt-0.5 text-[11px] text-slate-400">Sudah mengisi hari ini</p>
    </div>
</section>

{{-- Form Daftar Peserta Baru --}}
<section class="rounded-2xl border border-slate-200 bg-white shadow-xs overflow-hidden">
    <details {{ $hasPesertaFormErrors ? 'open' : '' }}>
        <summary class="flex items-center justify-between gap-3 px-5 py-4 sm:px-6 cursor-pointer select-none hover:bg-slate-50/70">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Daftarkan Peserta PKL Baru</h2>
                <p class="text-xs text-slate-500">Buat akun login peserta beserta jadwal jam masuk, jam pulang, dan toleransi.</p>
            </div>
            <span class="inline-flex items-center rounded-lg bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700">
                + Tambah Peserta
            </span>
        </summary>

        <form method="POST" action="{{ route('mentor.peserta.store') }}" class="border-t border-slate-200 p-5 sm:p-6 space-y-4 bg-slate-50/40">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div>
                    <label for="peserta_name" class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap *</label>
                    <input id="peserta_name"
                           type="text"
                           name="name"
                           value="{{ old('name') }}"
                           required
                           placeholder="Budi Santoso"
                           class="w-full rounded-xl border bg-white px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 {{ $errors->has('name') ? 'border-rose-400' : 'border-slate-300' }}">
                    @error('name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="peserta_email" class="block text-xs font-semibold text-slate-700 mb-1">Email *</label>
                    <input id="peserta_email"
                           type="email"
                           name="email"
                           value="{{ old('email') }}"
                           required
                           placeholder="peserta@email.com"
                           class="w-full rounded-xl border bg-white px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 {{ $errors->has('email') ? 'border-rose-400' : 'border-slate-300' }}">
                    @error('email') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="peserta_password" class="block text-xs font-semibold text-slate-700 mb-1">Password Awal * (min. 8)</label>
                    <input id="peserta_password"
                           type="password"
                           name="password"
                           required
                           minlength="8"
                           placeholder="Minimal 8 karakter"
                           class="w-full rounded-xl border bg-white px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 {{ $errors->has('password') ? 'border-rose-400' : 'border-slate-300' }}">
                    @error('password') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="peserta_phone" class="block text-xs font-semibold text-slate-700 mb-1">No. WhatsApp * (08 / 628)</label>
                    <input id="peserta_phone"
                           type="text"
                           name="phone"
                           value="{{ old('phone') }}"
                           required
                           placeholder="081234567890"
                           class="w-full rounded-xl border bg-white px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 {{ $errors->has('phone') ? 'border-rose-400' : 'border-slate-300' }}">
                    @error('phone') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 lg:grid-cols-4 gap-4 items-end">
                <div>
                    <label for="jam_masuk_standar" class="block text-xs font-semibold text-slate-700 mb-1">Jam Masuk Standar</label>
                    <input id="jam_masuk_standar"
                           type="time"
                           name="jam_masuk_standar"
                           value="{{ old('jam_masuk_standar', '08:00') }}"
                           class="w-full rounded-xl border bg-white px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 {{ $errors->has('jam_masuk_standar') ? 'border-rose-400' : 'border-slate-300' }}">
                    @error('jam_masuk_standar') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="jam_pulang_standar" class="block text-xs font-semibold text-slate-700 mb-1">Jam Pulang Standar</label>
                    <input id="jam_pulang_standar"
                           type="time"
                           name="jam_pulang_standar"
                           value="{{ old('jam_pulang_standar', '17:00') }}"
                           class="w-full rounded-xl border bg-white px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 {{ $errors->has('jam_pulang_standar') ? 'border-rose-400' : 'border-slate-300' }}">
                    @error('jam_pulang_standar') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="toleransi_menit" class="block text-xs font-semibold text-slate-700 mb-1">Toleransi (Menit)</label>
                    <input id="toleransi_menit"
                           type="number"
                           name="toleransi_menit"
                           min="0"
                           max="120"
                           value="{{ old('toleransi_menit', 15) }}"
                           class="w-full rounded-xl border bg-white px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 {{ $errors->has('toleransi_menit') ? 'border-rose-400' : 'border-slate-300' }}">
                    @error('toleransi_menit') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <button type="submit"
                            class="w-full rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-xs hover:bg-indigo-700 transition cursor-pointer">
                        Simpan Peserta
                    </button>
                </div>
            </div>
        </form>
    </details>
</section>

{{-- Tabel Monitoring Peserta --}}
<section class="rounded-2xl border border-slate-200 bg-white shadow-xs overflow-hidden">
    <div class="px-5 py-4 sm:px-6 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div>
            <h2 class="text-base sm:text-lg font-semibold text-slate-900">
                Daftar Peserta &amp; Aktivitas ({{ $tanggalCarbon->translatedFormat('d M Y') }})
            </h2>
            <p class="text-xs text-slate-500">Verifikasi kehadiran/izin dan validasi laporan harian langsung per peserta.</p>
        </div>
    </div>

    @if($pesertaList->isEmpty())
        <div class="px-6 py-12 text-center text-sm text-slate-500">
            Belum ada peserta PKL yang terdaftar. Silakan tambahkan peserta melalui form di atas.
        </div>
    @else
        <div class="divide-y divide-slate-200">
            @foreach($pesertaList as $peserta)
                @php
                    $att = $peserta->attendances->first();
                    $log = $peserta->dailyLogs->first();
                    $attStatus = $attBadge($att?->status);
                    $izinStatus = $izinBadge($att?->status_izin);
                    $logStatus = $logBadge($log?->status_validasi);
                @endphp

                <div class="p-4 sm:p-6 space-y-4 hover:bg-slate-50/40 break-words">
                    {{-- Baris Identitas Peserta + Hapus --}}
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="space-y-0.5 min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-base font-bold text-slate-900">{{ $peserta->name }}</h3>
                                <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $attStatus['class'] }}">
                                    {{ $attStatus['label'] }}
                                    @if($att && $att->status === 'terlambat' && $att->menit_terlambat > 0)
                                        (+{{ $att->menit_terlambat }}m)
                                    @endif
                                </span>
                            </div>
                            <p class="text-xs text-slate-500">
                                {{ $peserta->email }} &middot; WA: {{ $peserta->phone ?? '-' }}
                                &middot; Jadwal {{ substr($peserta->jam_masuk_standar ?? '08:00:00', 0, 5) }}–{{ substr($peserta->jam_pulang_standar ?? '17:00:00', 0, 5) }}
                                (toleransi {{ $peserta->toleransi_menit ?? 15 }} mnt)
                            </p>
                        </div>

                        <form method="POST"
                              action="{{ route('mentor.peserta.destroy', $peserta) }}"
                              onsubmit="return confirm('Yakin ingin menghapus akun peserta {{ addslashes($peserta->name) }}? Semua data absensi dan laporan peserta ini akan ikut terhapus.')">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                    class="inline-flex items-center gap-1.5 rounded-xl border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100 transition cursor-pointer">
                                Hapus Peserta
                            </button>
                        </form>
                    </div>

                    {{-- Grid 2 Kolom: Kehadiran/Izin & Laporan Harian --}}
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                        {{-- Panel Kehadiran & Verifikasi Izin/Sakit --}}
                        <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-xs font-bold uppercase tracking-wide text-slate-500">Kehadiran &amp; Verifikasi</p>
                                @if($att)
                                    <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $izinStatus['class'] }}">
                                        Verifikasi: {{ $izinStatus['label'] }}
                                    </span>
                                @endif
                            </div>

                            @if(!$att)
                                <p class="text-xs text-slate-500">Peserta belum melakukan absensi atau pengajuan izin pada tanggal ini.</p>
                            @else
                                <div class="grid grid-cols-3 gap-2 rounded-lg bg-white p-2.5 border border-slate-200/80 text-xs">
                                    <div>
                                        <span class="block text-slate-400">Clock-In</span>
                                        <span class="font-semibold tabular-nums text-slate-900">{{ $att->clock_in ? substr($att->clock_in, 0, 5) . ' WIB' : '—' }}</span>
                                    </div>
                                    <div>
                                        <span class="block text-slate-400">Clock-Out</span>
                                        <span class="font-semibold tabular-nums text-slate-900">{{ $att->clock_out ? substr($att->clock_out, 0, 5) . ' WIB' : '—' }}</span>
                                    </div>
                                    <div>
                                        <span class="block text-slate-400">Durasi</span>
                                        <span class="font-semibold tabular-nums text-slate-900">{{ $formatDurasi($att->durasi_kerja_menit) }}</span>
                                    </div>
                                </div>

                                @if($att->keterangan_izin)
                                    <div class="text-xs text-slate-700 bg-white rounded-lg p-2.5 border border-slate-200/80">
                                        <span class="font-semibold">Keterangan {{ strtoupper($att->status) }}:</span>
                                        {{ $att->keterangan_izin }}
                                    </div>
                                @endif

                                @if($att->bukti_izin_path)
                                    <div>
                                        <a href="{{ \Illuminate\Support\Facades\Storage::url($att->bukti_izin_path) }}"
                                           target="_blank"
                                           rel="noopener noreferrer"
                                           class="inline-flex items-center gap-1 text-xs font-semibold text-indigo-600 hover:underline">
                                            Lihat Lampiran Bukti &rarr;
                                        </a>
                                    </div>
                                @endif

                                <form method="POST" action="{{ route('mentor.attendance.verify', $att) }}" class="space-y-2 pt-1">
                                    @csrf
                                    @method('PATCH')
                                    <input type="text"
                                           name="catatan_mentor"
                                           value="{{ $att->catatan_mentor }}"
                                           maxlength="500"
                                           placeholder="Catatan mentor (opsional)..."
                                           class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                                    <div class="flex flex-wrap gap-2">
                                        <button type="submit"
                                                name="status_verifikasi"
                                                value="disetujui"
                                                class="rounded-lg bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-emerald-700 transition cursor-pointer">
                                            Setujui
                                        </button>
                                        <button type="submit"
                                                name="status_verifikasi"
                                                value="ditolak"
                                                class="rounded-lg bg-rose-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-rose-700 transition cursor-pointer">
                                            Tolak
                                        </button>
                                    </div>
                                </form>
                            @endif
                        </div>

                        {{-- Panel Laporan Harian & Validasi --}}
                        <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-xs font-bold uppercase tracking-wide text-slate-500">Laporan Harian</p>
                                <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $logStatus['class'] }}">
                                    {{ $logStatus['label'] }}
                                </span>
                            </div>

                            @if(!$log)
                                <p class="text-xs text-slate-500">Peserta belum mengisi laporan harian pada tanggal ini.</p>
                            @else
                                <div class="rounded-lg bg-white p-3 border border-slate-200/80 space-y-1.5 text-xs">
                                    <p class="text-slate-800 whitespace-pre-line">{{ $log->kegiatan }}</p>
                                    @if($log->kendala)
                                        <p class="text-slate-600 border-t border-slate-100 pt-1.5">
                                            <span class="font-semibold">Kendala:</span> {{ $log->kendala }}
                                        </p>
                                    @endif
                                </div>

                                <form method="POST" action="{{ route('mentor.daily-logs.validate', $log) }}" class="space-y-2 pt-1">
                                    @csrf
                                    @method('PATCH')
                                    <input type="text"
                                           name="catatan_mentor"
                                           value="{{ $log->catatan_mentor }}"
                                           maxlength="500"
                                           placeholder="Catatan validasi mentor (opsional)..."
                                           class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                                    <div class="flex flex-wrap gap-2">
                                        <button type="submit"
                                                name="status_validasi"
                                                value="disetujui"
                                                class="rounded-lg bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-emerald-700 transition cursor-pointer">
                                            Setujui Laporan
                                        </button>
                                        <button type="submit"
                                                name="status_validasi"
                                                value="revisi"
                                                class="rounded-lg bg-amber-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-amber-700 transition cursor-pointer">
                                            Minta Revisi
                                        </button>
                                    </div>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</section>
@endsection
