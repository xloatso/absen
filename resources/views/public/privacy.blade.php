@extends('layouts.public')
@section('title', 'Kebijakan privasi')
@section('description', 'Kebijakan privasi Absensi PKL: data yang dikumpulkan, foto kehadiran, siapa yang dapat mengakses, tempat penyimpanan, dan cara menghapus data.')
@section('content')
<p class="eyebrow">Informasi</p>
<h1>Kebijakan privasi</h1>
<p class="muted">Terakhir diperbarui 14 Desember 2026. Berlaku untuk penggunaan aplikasi Absensi PKL oleh peserta dan mentor pembimbing.</p>

<h2>Data yang dikumpulkan</h2>
<ul>
<li><strong>Akun:</strong> nama, alamat email, nomor WhatsApp, jadwal masuk dan pulang, serta kata sandi yang disimpan dalam bentuk hash.</li>
<li><strong>Kehadiran:</strong> tanggal, jam masuk dan pulang, status, alamat IP saat Clock-In dan Clock-Out, serta <strong>foto dari kamera</strong> pada saat Clock-In dan Clock-Out.</li>
<li><strong>Izin atau sakit:</strong> keterangan dan bukti pendukung bila diunggah.</li>
<li><strong>Laporan harian:</strong> kegiatan, kendala, dan catatan mentor.</li>
<li><strong>Tugas:</strong> catatan pengumpulan, lampiran, serta penilaian dan catatan mentor.</li>
</ul>

<h2>Tujuan penggunaan</h2>
<p>Data dipakai untuk mencatat kehadiran, memantau dan membimbing kegiatan PKL, menilai tugas, dan menyusun rekap progres. Data tidak dipakai untuk iklan dan tidak dijual.</p>

<h2>Foto kehadiran</h2>
<p>Saat kamu menekan Ambil foto, browser meminta lokasi perangkat satu kali. Lokasi wajib tersedia agar absen dapat dikirim; koordinat dan perkiraan akurasi dicetak pada foto bersama waktu server. Lokasi tidak dipantau terus-menerus dan tidak dimasukkan ke rekap WhatsApp. Kamera menyala selama panel foto terbuka dan dimatikan setelah foto diambil. Foto disimpan di penyimpanan privat, tidak memiliki alamat publik, dan hanya dapat dibuka oleh peserta yang bersangkutan dan mentor pembimbingnya melalui halaman aplikasi.</p>

<h2>Siapa yang dapat melihat data</h2>
<ul>
<li>Peserta melihat data miliknya sendiri.</li>
<li>Mentor melihat data peserta bimbingannya saja.</li>
<li>Peserta tidak dapat melihat data peserta lain.</li>
<li>Penyedia infrastruktur teknis (hosting, database, dan penyimpanan berkas) memproses data hanya untuk menjalankan aplikasi.</li>
</ul>

<h2>Penyimpanan dan keamanan</h2>
<p>Data disimpan di database PostgreSQL terkelola dan berkas di penyimpanan privat, dengan koneksi terenkripsi (HTTPS). Akses dibatasi menurut peran, setiap permintaan diperiksa kepemilikannya, dan kata sandi tidak disimpan dalam bentuk asli.</p>

<h2>Cookie</h2>
<p>Aplikasi hanya memakai cookie sesi dan cookie keamanan (CSRF) yang diperlukan agar kamu tetap masuk. Tidak ada cookie pelacak atau iklan.</p>

<h2>Notifikasi WhatsApp</h2>
<p>Notifikasi bersifat opsional dan hanya berjalan bila diaktifkan oleh pengelola. Kamu dapat mengatur persetujuan di menu Profil dan akun. Bila diaktifkan, ringkasan kehadiran dan laporan harian dapat dikirim ke grup WhatsApp PKL melalui layanan Fonnte.</p>

<h2>Penyimpanan dan penghapusan</h2>
<p>Data disimpan selama masa PKL. Ketika mentor menghapus akun peserta, seluruh riwayat kehadiran, foto, laporan, tugas, dan lampiran peserta tersebut ikut dihapus. Lama penyimpanan setelah PKL berakhir mengikuti ketentuan sekolah atau mentor pembimbing.</p>

<h2>Hak kamu</h2>
<p>Untuk memperbaiki data, meminta salinan, atau meminta penghapusan akun, hubungi mentor pembimbing. Kamu dapat memperbarui nama, email, nomor WhatsApp, dan kata sandi sendiri di menu Profil dan akun.</p>

<h2>Perubahan kebijakan</h2>
<p>Kebijakan ini dapat diperbarui. Tanggal pembaruan terakhir tercantum di bagian atas halaman.</p>

<p style="margin-top:34px"><a href="{{ route('guide') }}">Baca panduan penggunaan</a></p>
@endsection
