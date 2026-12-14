# 04 - Development Planning

Dokumen ini mengatur urutan pengerjaan. Aturan kerja: **tidak ada pengembangan sebelum perencanaan disetujui mentor**, dan tiap phase dikerjakan, diuji, lalu dilaporkan sebelum phase berikutnya dimulai.

Estimasi memakai satuan "hari kerja" untuk satu pengembang. Angka ini perkiraan awal dan akan dikoreksi setelah Phase 1 selesai.

## 1. Prinsip pengerjaan

1. Satu phase pada satu waktu. Phase 2 dimulai setelah laporan Phase 1 disetujui.
2. Semua perubahan skema berupa migrasi tambahan (additive). Tidak ada `migrate:fresh` di production.
3. Pola kode existing diikuti: transaksi + `lockForUpdate`, validasi di controller, pengecekan kepemilikan `mentor_id`, `EvidenceStorage` untuk berkas.
4. UI memakai komponen dan CSS existing. Tidak ada warna, font, atau library UI baru.
5. Nama route lama dipertahankan. Route baru ditambahkan.
6. Setiap tugas selesai bila kodenya lulus test terkait dan `pint --test`.
7. Deploy ke production hanya setelah persetujuan eksplisit, dengan cadangan Neon sebelum migrasi.

## 2. Phase 1 - MVP

Tujuan: bukti kehadiran terpercaya, akun bisa dipulihkan, dan tiap peran punya halaman awal yang sesuai.

### 2.1 Urutan tugas

Urutan ditentukan oleh ketergantungan, bukan oleh nomor fitur.

| Urut | Tugas | Fitur | Perkiraan | Bergantung pada |
|------|-------|-------|-----------|-----------------|
| 1 | Tiga migrasi additive (foto di `attendances`, `must_change_password` di `users`, `reviewed_by/at` di `daily_logs`) + update `$fillable` dan casts model | - | 0,5 | - |
| 2 | Generalisasi `EvidenceStorage` (folder, regex URL, unduhan inline) + test | F7 | 1 | 1 |
| 3 | `SecurityHeaders`: `Permissions-Policy` `camera=(self)` + test header | F7 | 0,25 | - |
| 4 | Clock-In/Out wajib foto: validasi, proses ulang GD, unggah, kompensasi hapus, route foto peserta dan mentor, hapus foto saat reset/hapus akun | F7, F8 | 2 | 1, 2 |
| 5 | JavaScript kamera di `app.js` + ikon baru + panel kamera di `peserta/attendance.blade.php` + kolom Foto di riwayat | F7, F8 | 2 | 3, 4 |
| 6 | Foto di detail peserta mentor | F8 | 0,5 | 4 |
| 7 | Reset kata sandi mentor: route, aksi di `MonitoringController`, UI di `mentor/participant.blade.php`, hapus sesi, kata sandi sementara satu kali | F4 | 1 | 1 |
| 8 | Middleware `ForcePasswordChange` + mode wajib ganti sandi di `/profil` + `ProfileController::password` mengosongkan flag | F4 | 1 | 1, 7 |
| 9 | Aturan sandi `storePeserta` `min:12` | G5 | 0,25 | - |
| 10 | Login: copywriting baru + blok bantuan lupa kata sandi | F2, F3 | 0,5 | - |
| 11 | Dashboard peserta + redirect login/`/` | F5 | 1,5 | 4 |
| 12 | Dashboard mentor + redirect login/`/` | F6 | 1,5 | - |
| 13 | Daily log: catat `reviewed_by/at`, tampilkan feedback dan reviewer, feedback di dashboard | F9 | 1 | 1, 11 |
| 14 | Perbarui test existing yang terdampak (redirect, Clock-In dengan foto) dan e2e Playwright | - | 1 | 4, 11, 12 |
| 15 | Verifikasi akhir (`php artisan test`, `pint --test`, `npm run build`), uji manual, laporan Phase 1 | - | 1 | semua |

Total perkiraan: sekitar 15 hari kerja satu pengembang. Dengan pembagian di bagian 5, kurang lebih 8-9 hari kalender.

### 2.2 Definisi selesai Phase 1

- Peserta tidak bisa Clock-In atau Clock-Out tanpa foto. Foto tersimpan di Blob private dan hanya terbuka bagi pemilik dan mentor pembimbing.
- Waktu absen berasal dari server (WIB).
- Mentor dapat mereset kata sandi peserta bimbingannya. Mentor lain mendapat 403. Peserta yang direset wajib mengganti sandi dan sesi lamanya terhapus.
- `/login` menampilkan bantuan lupa kata sandi dan teks branding baru.
- Peserta dan mentor masuk ke dashboard masing-masing.
- Daily log dan feedback berjalan dan mencatat reviewer.
- Data lama (tanpa foto) tetap tampil normal.
- Seluruh perintah verifikasi di bagian 4 lulus.
- Laporan Phase 1 diserahkan: daftar file yang berubah dan cara pengujian.

## 3. Phase 2 dan Phase 3

### 3.1 Phase 2 - Task Management dan Learning

Dimulai setelah laporan Phase 1 disetujui.

| Urut | Tugas | Perkiraan |
|------|-------|-----------|
| 1 | Migrasi `tasks` dan `learning_materials` + model + relasi di `User` | 1 |
| 2 | Generalisasi folder `tugas/` dan `materi/` di `EvidenceStorage` | 0,5 |
| 3 | Mentor: CRUD tugas, pilih satu atau banyak peserta | 2 |
| 4 | Peserta: daftar, detail, pengumpulan tugas (catatan + berkas opsional) | 2 |
| 5 | Mentor: penilaian tugas (`approved` / `revision` + catatan) | 1 |
| 6 | Mentor: CRUD materi (link, berkas, teks) dan terbit/sembunyikan | 2 |
| 7 | Peserta: daftar dan detail materi | 1 |
| 8 | Menu sidebar, label `x-status`, widget tugas di dashboard, copywriting login yang menyebut tugas dan materi | 1 |
| 9 | Test, perbaikan, verifikasi, laporan | 1,5 |

Perkiraan: sekitar 12 hari kerja.

Pertanyaan yang perlu keputusan mentor sebelum Phase 2: ukuran dan jenis berkas yang diizinkan untuk pengumpulan tugas dan materi, serta apakah tugas boleh dikumpulkan setelah tenggat.

### 3.2 Phase 3 - Progress Tracking dan polish

| Urut | Tugas | Perkiraan |
|------|-------|-----------|
| 1 | Service penghitung progres dari `attendances`, `daily_logs`, `tasks` | 2 |
| 2 | Halaman progres peserta dan mentor (kartu angka, tabel mingguan, grafik SVG/CSS) | 3 |
| 3 | Pencatatan materi dibuka (tabel `learning_material_reads`) bila disetujui | 1 |
| 4 | Retensi foto: perintah terjadwal untuk menghapus foto setelah masa PKL, sesuai keputusan Q2 | 1,5 |
| 5 | Polish: aksesibilitas, performa query, tampilan mobile, perapian pesan error | 2 |
| 6 | Test, verifikasi, laporan, dokumentasi README | 1,5 |

Perkiraan: sekitar 11 hari kerja.

## 4. Rencana testing

### 4.1 Perintah verifikasi

| Perintah | Tujuan | Kapan |
|----------|--------|-------|
| `php artisan test` | Seluruh test PHPUnit (SQLite `:memory:`) | Setiap tugas, dan sebelum deploy |
| `vendor/bin/pint --test` | Pemeriksaan gaya kode tanpa mengubah berkas | Sebelum commit |
| `vendor/bin/pint` | Merapikan bila `--test` gagal | Bila perlu |
| `npm run build` | Memastikan bundle Vite dan Tailwind terbentuk | Setelah mengubah `app.js`, CSS, atau Blade |
| `npx playwright test` | Alur browser (`tests/browser/workflows.spec.js`) pada database terisolasi | Akhir phase. Tidak diarahkan ke production. |

Semua dijalankan dari folder `~/absen`.

### 4.2 Test otomatis yang ditambahkan di Phase 1

Test existing yang relevan: `PklEndToEndFlowTest`, `SecurityAndWorkflowTest`, `TimeRulesTest`, `LeaveSubmissionTest`, `EvidenceStorageTest`, `NotificationDeliveryTest`. Test baru ditambahkan di berkas baru atau di berkas tersebut sesuai topik.

| Area | Kasus uji |
|------|-----------|
| Foto Clock-In | Berhasil dengan foto valid, kolom `foto_clock_in_path` terisi, `clock_in` berasal dari waktu server (gunakan `Carbon::setTestNow`) |
| Foto Clock-In | Ditolak: tanpa foto, bukan gambar, tipe salah (PNG/PDF), terlalu besar, dimensi di luar batas |
| Foto Clock-In | Clock-In kedua hari yang sama ditolak dan foto yang baru diunggah dihapus (kompensasi) |
| Foto Clock-Out | Berhasil setelah Clock-In. Ditolak tanpa Clock-In, tanpa foto, atau Clock-Out ganda |
| Aturan existing | Terlambat/tepat waktu, kunci izin/sakit, durasi kerja tetap benar |
| Akses foto | Pemilik: 200. Mentor pembimbing: 200. Peserta lain: 403. Mentor lain: 403. Tamu: redirect ke login. `jenis` selain `masuk`/`pulang`: 404. Foto kosong: 404 |
| Header foto | `Content-Type: image/jpeg`, `Cache-Control` mengandung `no-store` |
| Storage | Regex URL menerima `foto-kehadiran` dan `bukti-izin`, menolak folder atau host lain (`Http::fake`) |
| Reset absensi / hapus akun | Foto ikut terhapus |
| Header keamanan | `Permissions-Policy` memuat `camera=(self)`, `microphone=()` |
| Reset sandi | Mentor pembimbing berhasil: hash berubah, `must_change_password` true, sesi peserta terhapus, sandi sementara ada di flash sekali dan tidak ada di log |
| Reset sandi | Mentor lain 403. Peserta 403. Target mentor (bukan peserta) 403. Throttle berlaku |
| Wajib ganti sandi | Peserta dengan flag diarahkan ke `/profil` dari semua route lain. Setelah ganti sandi, flag false dan akses normal |
| Sandi peserta baru | `storePeserta` menolak sandi di bawah 12 karakter |
| Login | Redirect peserta ke `peserta.dashboard`, mentor ke `mentor.dashboard`. Halaman login memuat blok bantuan |
| RBAC dashboard | Peserta ke `/mentor/dashboard`: 403. Mentor ke `/peserta/dashboard`: 403. Tamu: redirect login |
| Dashboard peserta | Menampilkan status hari ini dan hanya data milik sendiri |
| Dashboard mentor | Menghitung hanya peserta bimbingannya, daftar izin pending dan laporan menunggu |
| Daily log | `reviewed_by` dan `reviewed_at` terisi saat validasi. Peserta hanya melihat laporan sendiri. Mentor lain 403 |
| Data lama | Baris `attendances` tanpa foto tampil di riwayat tanpa error |

Pengujian kamera di browser (`getUserMedia`) tidak dapat dijalankan di PHPUnit. Pendekatannya:

- Playwright dengan flag Chromium `--use-fake-ui-for-media-stream` dan `--use-fake-device-for-media-stream` untuk alur Clock-In sampai muncul di riwayat.
- Uji manual di perangkat nyata (lihat 4.3).

### 4.3 Uji manual (dilakukan sebelum laporan Phase 1)

| # | Skenario | Hasil yang diharapkan |
|---|----------|-----------------------|
| 1 | Peserta login, buka Absensi, Clock-In, izinkan kamera, ambil foto, kirim | Waktu server tercatat, foto tampil di riwayat |
| 2 | Tolak izin kamera | Pesan bantuan, tidak ada absensi tercatat |
| 3 | Clock-Out dengan foto | Durasi kerja terisi |
| 4 | Clock-In kedua di hari yang sama | Ditolak |
| 5 | Mentor membuka detail peserta | Foto masuk dan pulang tampil |
| 6 | Peserta lain membuka URL foto milik peserta pertama | 403 |
| 7 | Mentor mereset sandi peserta | Sandi sementara tampil sekali. Muat ulang halaman, sandi tidak tampil lagi |
| 8 | Peserta login dengan sandi sementara | Diarahkan ke ganti sandi, tidak bisa membuka Absensi sebelum diganti |
| 9 | Peserta login di dua perangkat, mentor mereset | Sesi lama keluar |
| 10 | `/login` dibuka di layar kecil | Blok bantuan terbaca, tombol bisa ditekan |
| 11 | Dashboard peserta dan mentor | Angka sesuai data. Layout sage tetap konsisten |
| 12 | Mentor memberi `revision` pada laporan | Peserta melihat status dan catatan di dashboard dan halaman laporan |
| 13 | Buka halaman di Chrome Android dan Safari iOS | Kamera dan pratinjau berfungsi |
| 14 | Lihat riwayat absensi lama (tanpa foto) | Tampil "Tanpa foto", tanpa error |

### 4.4 Verifikasi sebelum deploy

1. Cadangan atau branch Neon dibuat.
2. Migrasi dijalankan di database lokal salinan dan di staging bila ada, lalu di production lewat endpoint Neon langsung.
3. Deploy dengan `npx vercel deploy --prod --yes` hanya setelah persetujuan mentor.
4. Uji asap di production dengan akun uji: login, Clock-In dengan foto, lihat foto sebagai mentor, reset sandi akun uji.
5. Pastikan `BLOB_READ_WRITE_TOKEN` terpasang dan foto muncul di folder `foto-kehadiran/` pada Blob.

## 5. Pembagian tugas tim

Nama anggota belum tercatat di repo, jadi pembagian memakai peran. Isi kolom "PIC" setelah mentor menyetujui.

| Peran | PIC | Tanggung jawab Phase 1 |
|-------|-----|------------------------|
| Backend | (Akmal) | Tugas 1, 2, 3, 4, 6 (sisi controller), 7, 8, 9, 12, 13 |
| Frontend (Blade/CSS/JS) | (Rizky) | Tugas 5, 6 (tampilan), 10, 11, 12 (tampilan), kamera di `app.js` |
| QA dan dokumentasi | (Fachri) | Tugas 14 dan 15, skenario uji manual, laporan Phase 1, pembaruan README |

Aturan kolaborasi:

- Satu branch per tugas atau kelompok tugas kecil, digabung ke `main` lewat review.
- Branch `frontend` yang sudah ada berbeda jauh dari `main` (struktur controller berbeda). Pekerjaan baru dimulai dari `main` supaya tidak mencampur arsitektur.
- Perubahan yang menyentuh `EvidenceStorage`, `SecurityHeaders`, dan migrasi harus ditinjau Backend dan QA.
- Perubahan Blade/CSS ditinjau terhadap halaman existing agar gaya tetap konsisten.

## 6. Risiko dan mitigasi

| Risiko | Tingkat | Mitigasi |
|--------|---------|----------|
| Kamera tidak berjalan di sebagian perangkat | Sedang | Uji di Android dan iOS sejak tugas 5, pesan error jelas, keputusan Q1 |
| Unggahan Blob lambat di jaringan seluler | Sedang | Kompresi di browser, foto kecil, timeout 30 detik, tombol bisa diulang |
| Foto yatim di Blob | Rendah | Hapus kompensasi, hapus saat reset dan hapus akun, perintah pembersihan di Phase 3 |
| Test existing gagal karena perubahan redirect dan wajib foto | Tinggi (pasti) | Tugas 14 khusus memperbarui test |
| Migrasi production mengganggu data | Rendah | Additive saja, kolom nullable atau default, cadangan Neon, endpoint langsung |
| Perubahan melebar di luar scope | Sedang | Hanya fitur di dokumen ini. Tambahan dicatat untuk phase berikutnya. |

## 7. Template pesan WhatsApp untuk review mentor

### 7.1 Permintaan persetujuan perencanaan

```
Selamat [pagi/siang/sore], Pak/Bu [Nama Mentor].

Perencanaan pengembangan Absensi PKL sudah kami susun dan siap ditinjau.
Dokumen ada di folder docs/planning/ pada repo:
1. 01-konsep-dan-prd.md (konsep, PRD, hak akses, fitur)
2. 02-technical-planning.md (stack dan rencana teknis)
3. 03-uiux-dan-erd.md (halaman, wireframe, alur, ERD)
4. 04-development-planning.md (tahapan, testing, tim)

Ringkasan Phase 1:
- Absensi wajib foto kamera (masuk dan pulang), disimpan privat
- Bantuan lupa kata sandi dan reset kata sandi peserta oleh mentor
- Dashboard terpisah untuk peserta dan mentor
- Daily log dengan feedback mentor yang lebih jelas

Tampilan dan warna aplikasi tidak berubah.
Mohon dicek dan dikabari: disetujui, atau ada revisi.
Pengerjaan baru dimulai setelah ada persetujuan Bapak/Ibu.

Terima kasih.
[Nama] - [Kelas/Tim]
```

### 7.2 Pertanyaan keputusan (opsional, kirim bersama 7.1)

```
Ada 3 hal yang kami minta keputusan dari Bapak/Ibu:
1. Jika kamera peserta tidak berfungsi, apakah absen boleh dicatat
   manual oleh mentor? (usulan kami: tidak ada pengecualian otomatis)
2. Berapa lama foto kehadiran disimpan? (usulan kami: selama masa PKL)
3. Apakah perlu persetujuan tertulis peserta untuk pengambilan foto?
   (usulan kami: ya, di luar aplikasi)
```

### 7.3 Laporan Phase 1 selesai

```
Selamat [pagi/siang/sore], Pak/Bu [Nama Mentor].

Phase 1 Absensi PKL sudah selesai dan lulus pengujian:
- php artisan test: [jumlah] test lulus
- pint --test: lulus
- npm run build: berhasil

Yang sudah bisa dicoba:
1. Absensi dengan foto kamera
2. Reset kata sandi peserta oleh mentor
3. Dashboard peserta dan mentor
4. Feedback laporan harian

Daftar file yang diubah dan cara pengujian ada di [lokasi laporan].
Mohon dicoba dan dikabari hasilnya. Phase 2 (tugas dan materi belajar)
akan kami mulai setelah Phase 1 disetujui.

Terima kasih.
[Nama] - [Kelas/Tim]
```

### 7.4 Permintaan uji coba oleh mentor

```
Bapak/Ibu, mohon bantu uji coba dengan langkah berikut:
1. Login sebagai mentor di [URL], buka Dashboard.
2. Buka detail satu peserta, lihat foto kehadiran.
3. Coba "Reset kata sandi" pada akun uji [email akun uji].
4. Berikan feedback pada satu laporan harian.
Kalau ada yang kurang jelas atau tidak berjalan, kirim tangkapan layar ke saya.
```

### 7.5 Pemberitahuan ke peserta (setelah deploy)

```
Halo peserta PKL. Mulai [tanggal], Clock-In dan Clock-Out memakai foto kamera.
1. Izinkan akses kamera saat browser meminta.
2. Foto hanya bisa dilihat oleh kamu dan mentor.
3. Jika lupa kata sandi, hubungi mentor. Mentor akan memberi kata sandi
   sementara yang harus kamu ganti saat login.
```

Pesan 7.5 tidak memuat kata sandi dan tidak dikirim lewat sistem notifikasi aplikasi.
