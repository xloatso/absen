@extends('layouts.public')
@section('title', 'Panduan penggunaan')
@section('description', 'Panduan menggunakan Absensi PKL: absen dengan foto kamera, laporan harian, tugas, materi belajar, progres, dan pemulihan kata sandi untuk peserta dan mentor.')
@section('content')
<p class="eyebrow">Informasi</p>
<h1>Panduan penggunaan</h1>
<p class="muted">Ringkasan cara memakai Absensi PKL. Akun dibuat oleh mentor pembimbing, jadi tidak ada pendaftaran mandiri.</p>

<h2>Untuk peserta PKL</h2>
<ol>
<li><strong>Masuk.</strong> Gunakan email dan kata sandi dari mentor. Setelah masuk, kamu melihat dashboard berisi status kehadiran, tugas, materi, dan feedback terbaru.</li>
<li><strong>Absen masuk dan pulang.</strong> Buka menu Absensi, tekan Clock-In, izinkan akses kamera, tekan Ambil foto, lalu izinkan lokasi. GPS wajib aktif: tanpa koordinat, foto tidak dapat dikirim. Periksa pratinjau sebelum mengirim. Lakukan hal yang sama untuk Clock-Out. Jam dicatat otomatis oleh sistem dan tidak bisa diubah dari perangkatmu.</li>
<li><strong>Izin atau sakit.</strong> Ajukan di halaman Absensi lengkap dengan keterangan dan bukti (opsional, maksimal 4 MB). Mentor akan menyetujui atau menolak.</li>
<li><strong>Laporan harian.</strong> Isi kegiatan dan kendala pada hari yang sama sebelum pukul 00:00 WIB. Laporan yang diminta revisi dapat diperbaiki pada hari yang sama. Laporan yang sudah disetujui tidak dapat diubah.</li>
<li><strong>Tugas.</strong> Buka menu Tugas, tandai "sedang dikerjakan", lalu kumpulkan dengan catatan (tempel tautan hasil kerja di catatan bila perlu) dan/atau lampiran maksimal 4 MB. Mentor dapat menyetujui atau meminta revisi. Tugas yang lewat tenggat tetap bisa dikumpulkan dan diberi tanda "Lewat tenggat".</li>
<li><strong>Materi belajar.</strong> Buka tautan, unduh berkas, atau baca panduan yang diterbitkan mentormu.</li>
<li><strong>Progres.</strong> Menu Progres menampilkan persentase kehadiran, laporan harian, dan tugas, beserta rincian per minggu.</li>
</ol>

<h2>Untuk mentor pembimbing</h2>
<ol>
<li><strong>Daftarkan peserta</strong> di menu Monitoring. Kata sandi awal minimal 12 karakter.</li>
<li><strong>Pantau kehadiran</strong> per tanggal, lihat foto masuk dan pulang di detail peserta, dan ekspor rekap ke CSV, Excel, atau PDF.</li>
<li><strong>Putuskan izin dan validasi laporan</strong> dari detail peserta. Dashboard menampilkan daftar yang menunggu tindakan.</li>
<li><strong>Beri tugas</strong> kepada satu, beberapa, atau semua peserta, lalu nilai pengumpulan dengan "Setujui" atau "Minta revisi".</li>
<li><strong>Bagikan materi</strong> berupa tautan, berkas, atau teks. Materi hanya terlihat oleh peserta setelah diterbitkan.</li>
<li><strong>Lihat progres</strong> seluruh peserta di menu Progres dan buka detail per peserta.</li>
</ol>

<h2>Lupa kata sandi</h2>
<p>Hubungi mentor pembimbing dan sebutkan nama serta email akunmu. Mentor membuat kata sandi sementara yang ditampilkan satu kali. Kamu wajib menggantinya saat masuk berikutnya. Kata sandi tidak dikirim lewat email atau WhatsApp.</p>

<h2>Kamera tidak berfungsi</h2>
<ul>
<li>Izinkan akses kamera saat browser bertanya. Bila sudah terlanjur menolak, buka pengaturan situs di browser dan izinkan kamera, lalu muat ulang halaman.</li>
<li>Tutup aplikasi lain yang sedang memakai kamera.</li>
<li>Gunakan browser terbaru dan buka aplikasi lewat alamat HTTPS.</li>
<li>Jika tetap gagal, hubungi mentor pembimbing.</li>
</ul>

<p style="margin-top:34px"><a href="{{ route('privacy') }}">Baca kebijakan privasi</a></p>
@endsection
