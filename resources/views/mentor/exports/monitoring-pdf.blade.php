<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rekap Absensi & Laporan Harian PKL — {{ $tanggal }}</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
            color: #1e293b;
            margin: 18px;
        }
        h1 {
            font-size: 16px;
            margin: 0 0 4px 0;
            color: #0f172a;
        }
        .meta {
            font-size: 10px;
            color: #475569;
            margin-bottom: 12px;
        }
        .rekap {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        .rekap td {
            border: 1px solid #cbd5e1;
            padding: 6px 8px;
            background: #f8fafc;
            text-align: center;
        }
        .rekap .label {
            display: block;
            font-size: 8px;
            color: #64748b;
            text-transform: uppercase;
        }
        .rekap .val {
            font-size: 13px;
            font-weight: bold;
            color: #0f172a;
        }
        table.data {
            width: 100%;
            border-collapse: collapse;
        }
        table.data th {
            background: #312e81;
            color: #ffffff;
            text-align: left;
            padding: 6px 7px;
            font-size: 9px;
            border: 1px solid #312e81;
        }
        table.data td {
            border: 1px solid #cbd5e1;
            padding: 5px 7px;
            vertical-align: top;
        }
        table.data tr:nth-child(even) td {
            background: #f8fafc;
        }
        .footer {
            margin-top: 14px;
            font-size: 8px;
            color: #64748b;
            text-align: right;
        }
    </style>
</head>
<body>
    <h1>Rekap Absensi &amp; Laporan Harian PKL</h1>
    <div class="meta">
        Tanggal: <strong>{{ \Carbon\Carbon::parse($tanggal, 'Asia/Jakarta')->translatedFormat('l, d F Y') }}</strong>
        &nbsp;|&nbsp; Mentor: <strong>{{ $mentor->name }}</strong>
        &nbsp;|&nbsp; Dicetak: {{ \Carbon\Carbon::now('Asia/Jakarta')->format('d/m/Y H:i') }} WIB
    </div>

    <table class="rekap">
        <tr>
            <td><span class="label">Total Peserta</span><span class="val">{{ $rekap['total_peserta'] ?? 0 }}</span></td>
            <td><span class="label">Tepat Waktu</span><span class="val">{{ $rekap['hadir'] ?? 0 }}</span></td>
            <td><span class="label">Terlambat</span><span class="val">{{ $rekap['terlambat'] ?? 0 }}</span></td>
            <td><span class="label">Sudah Clock-Out</span><span class="val">{{ $rekap['sudah_clock_out'] ?? 0 }}</span></td>
            <td><span class="label">Izin / Sakit</span><span class="val">{{ $rekap['izin_sakit'] ?? 0 }}</span></td>
            <td><span class="label">Belum Absen</span><span class="val">{{ $rekap['belum_absen'] ?? 0 }}</span></td>
            <td><span class="label">Laporan Terisi</span><span class="val">{{ $rekap['laporan_terisi'] ?? 0 }}</span></td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th style="width: 24px;">No</th>
                <th>Nama Peserta</th>
                <th>Clock-In</th>
                <th>Clock-Out</th>
                <th>Status</th>
                <th>Terlambat</th>
                <th>Durasi</th>
                <th>Status Izin</th>
                <th>Status Laporan</th>
                <th>Ringkasan Kegiatan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($pesertaList as $index => $peserta)
                @php
                    $att = $peserta->attendances->first();
                    $log = $peserta->dailyLogs->first();
                @endphp
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>
                        <strong>{{ $peserta->name }}</strong><br>
                        <span style="color:#64748b;font-size:8px;">{{ $peserta->email }}</span>
                    </td>
                    <td>{{ $att?->clock_in ? substr($att->clock_in, 0, 5) : '-' }}</td>
                    <td>{{ $att?->clock_out ? substr($att->clock_out, 0, 5) : '-' }}</td>
                    <td>{{ $att?->status ?? 'belum_absen' }}</td>
                    <td>{{ ($att?->menit_terlambat ?? 0) > 0 ? $att->menit_terlambat . ' mnt' : '-' }}</td>
                    <td>{{ $att?->durasi_kerja_menit !== null ? $att->durasi_kerja_menit . ' mnt' : '-' }}</td>
                    <td>{{ $att?->status_izin ?? '-' }}</td>
                    <td>{{ $log?->status_validasi ?? 'belum_terisi' }}</td>
                    <td>{{ $log?->kegiatan ? \Illuminate\Support\Str::limit($log->kegiatan, 120) : '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" style="text-align:center;color:#64748b;">Belum ada peserta PKL yang terdaftar.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        Sistem Absensi &amp; Laporan Harian PKL &bull; Asia/Jakarta (WIB)
    </div>
</body>
</html>
