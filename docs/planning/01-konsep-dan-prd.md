# 01 - Konsep dan PRD

Dokumen ini disusun dari kondisi repo saat ini (Laravel 12, Blade, PostgreSQL di Neon, Vercel Blob private, deploy di Vercel) dan keputusan final tim. Status: **menunggu persetujuan mentor**. Belum ada kode aplikasi yang diubah.

## 1. Keputusan final yang menjadi acuan

| # | Keputusan |
|---|-----------|
| 1 | Tabel `daily_logs` tetap dipakai. Tidak ada tabel `daily_activities`. Kolom yang kurang ditambah lewat migrasi tambahan. |
| 2 | Nilai role di database tetap `peserta` dan `mentor`. Route tetap `/peserta/...` dan `/mentor/...`. Dalam dokumen ini **peserta = Siswa PKL**. |
| 3 | Lupa kata sandi: bantuan di `/login` yang mengarahkan peserta ke mentor, ditambah reset password peserta oleh mentor di dashboard mentor. Alasannya SMTP/email nonaktif (`NOTIFICATION_EMAIL_ENABLED=false`, `MAIL_MAILER=log`). |
| 4 | Foto kehadiran wajib lewat kamera saat check-in dan check-out, dengan timestamp otomatis dari server. Foto disimpan di Vercel Blob private, mengikuti pola bukti izin yang sudah ada. |
| 5 | Tabel `tasks` dan `learning_materials` dibuat di Phase 2, bukan di migrasi Phase 1. |
| 6 | UI/UX tidak berubah: tema sage/hijau tua, layout sidebar, dan komponen Blade yang ada dipakai ulang. |

## 2. Konsep platform

### 2.1 Jenis platform: PKL Management & Learning Platform (Hybrid)

Platform ini adalah **hybrid**: manajemen kegiatan PKL (absensi, laporan harian, tugas) digabung dengan pembelajaran terarah (materi belajar dari mentor).

Alasan memilih hybrid, bukan hanya sistem absensi:

- Fondasi manajemen sudah berjalan di production: absensi, izin/sakit, laporan harian, validasi mentor, ekspor, dan notifikasi WhatsApp.
- Mentor PKL membimbing, bukan hanya mengawasi. Mentor perlu memberi tugas, membagikan materi, dan melihat perkembangan, tidak sebatas melihat siapa yang hadir.
- Pesertanya sedikit dan terikat ke satu mentor (`users.mentor_id`). Skala ini cukup dilayani aplikasi Laravel monolit tanpa layanan tambahan. LMS penuh (kuis, kelas, sertifikat) akan berlebihan.
- Fitur Phase 2-3 menambah tabel dan halaman saja. Alur absensi yang sudah stabil tidak dibongkar.

### 2.2 Evaluasi branding

| Aspek | Kondisi sekarang (dari repo) | Evaluasi | Keputusan |
|-------|------------------------------|----------|-----------|
| Nama | "Absensi PKL" (sidebar, judul halaman, `APP_NAME`) | Jelas dan sudah dikenal pengguna, tetapi hanya menggambarkan absensi | Nama produk **tidak diganti** agar URL, notifikasi WhatsApp, dan kebiasaan pengguna tetap. Cakupan diperluas lewat tagline. |
| Logo | Ikon `logs` (lucide) dalam kotak hijau `--accent` | Konsisten dan ringan | Dipertahankan |
| Warna | `--accent:#176448`, `--accent-soft:#ecf4ee`, latar sage `#f2f5f1` / `#f7f8f7` | Tenang, kontras cukup | Dipertahankan. Tidak ada warna baru. |
| Tipografi | Inter 400/500/600/700 (self-hosted lewat `@fontsource/inter`) | Terbaca baik di layar kecil | Dipertahankan |
| Copywriting login | "Kehadiran dan kegiatan, tercatat dengan rapi." Alur: Absensi → Laporan → Evaluasi | Belum menyebut tugas dan materi belajar | Diperkuat (lihat 2.3) |

### 2.3 Copywriting yang diusulkan

Perubahan hanya pada teks Blade, tanpa perubahan visual.

| Lokasi | Sekarang | Usulan |
|--------|----------|--------|
| Tagline login (`login.blade.php`, `<h2>`) | Kehadiran dan kegiatan, tercatat dengan rapi. | Hadir, belajar, dan berkembang selama PKL. |
| Deskripsi login | Satu tempat untuk mencatat absensi, mengisi laporan harian, dan memantau kegiatan praktik kerja lapangan. | Satu tempat untuk absensi, laporan harian, tugas, dan materi belajar selama praktik kerja lapangan. |
| Urutan alur login | Absensi → Laporan → Evaluasi | Absensi → Laporan → Tugas → Belajar |
| `<title>` login | Masuk - Sistem Absensi PKL | Masuk - Absensi PKL |
| Bantuan lupa sandi | Teks kaki halaman | Blok bantuan yang bisa dibuka (lihat dokumen 03, bagian 3.1) |

Menu tugas dan materi belajar baru muncul di sidebar setelah Phase 2 rilis. Copywriting yang menyebut keduanya dipasang bersamaan dengan rilis Phase 2 supaya tidak menjanjikan fitur yang belum ada.

## 3. PRD

### 3.1 Latar belakang

Aplikasi Absensi PKL sudah dipakai di production. Peserta mencatat Clock-In/Clock-Out, mengajukan izin/sakit, dan mengisi laporan harian. Mentor memantau, memverifikasi izin, memvalidasi laporan, dan mengekspor rekap (CSV, Excel, PDF). Pemberitahuan dikirim lewat WhatsApp (Fonnte) sebagai ringkasan harian grup.

Tahap berikutnya meningkatkan kepercayaan data kehadiran (bukti foto), menutup celah akses akun (lupa kata sandi), memberi tiap peran halaman awal yang sesuai, lalu memperluas ke tugas dan materi belajar.

### 3.2 Masalah dan gap aplikasi existing

Semua poin berikut diperiksa langsung di kode.

| # | Gap | Bukti di repo | Dampak |
|---|-----|---------------|--------|
| G1 | Clock-In/Out tidak punya bukti selain IP | `AttendanceController::clockIn/clockOut` hanya menyimpan `ip_clock_in`, `ip_clock_out` | Absen titip atau absen dari luar lokasi tidak bisa dibuktikan |
| G2 | Tidak ada jalur pemulihan akun | Login hanya menampilkan teks "Hubungi mentor". Tidak ada route atau fitur reset. Email nonaktif. | Peserta yang lupa kata sandi bergantung pada mentor yang harus mengakses database |
| G3 | Peserta tidak punya dashboard | Setelah login, peserta langsung ke `/peserta/absensi` | Tidak ada ringkasan hari ini, status laporan, atau feedback terbaru dalam satu layar |
| G4 | Mentor belum punya ringkasan "perlu tindakan" | `/mentor/monitoring` adalah daftar peserta per tanggal | Izin pending dan laporan menunggu validasi harus dicari satu per satu |
| G5 | Kebijakan kata sandi tidak seragam | `storePeserta` memakai `min:8`, `ProfileController::password` memakai `min:12`, README seeder meminta 12+ | Akun baru bisa memakai kata sandi yang lebih lemah dari aturan ganti sandi |
| G6 | Hapus/reset absensi tidak membersihkan semua berkas | `destroyPeserta` dan `resetAttendance` hanya menghapus `bukti_izin_path` | Foto kehadiran akan tertinggal di Blob jika tidak ditangani |
| G7 | Header keamanan memblokir kamera | `SecurityHeaders` mengirim `Permissions-Policy: camera=()` | Fitur kamera tidak akan berjalan sebelum header diubah |
| G8 | `EvidenceStorage` terikat ke folder `bukti-izin` | Regex `validateUrl` hanya menerima path `/bukti-izin/`, unduhan selalu `application/octet-stream` | Tidak bisa dipakai langsung untuk foto yang harus tampil inline |
| G9 | Belum ada manajemen tugas dan materi belajar | Tidak ada tabel atau halaman | Mentor memakai kanal lain di luar aplikasi |
| G10 | Feedback mentor pada laporan belum mencatat siapa dan kapan | `validateDailyLog` hanya mengisi `status_validasi` dan `catatan_mentor` | Tidak ada jejak waktu feedback |

### 3.3 Target pengguna

| Pengguna | Nilai di DB | Deskripsi |
|----------|-------------|-----------|
| **Mentor** | `role = 'mentor'` | Pembimbing PKL. Mengelola akun peserta bimbingannya (`users.mentor_id = mentor.id`), memverifikasi kehadiran, dan memberi feedback. |
| **Peserta (Siswa PKL)** | `role = 'peserta'` | Siswa yang menjalani PKL. Absen, mengisi laporan harian, mengajukan izin, dan di Phase 2 mengerjakan tugas serta membuka materi. |

Satu mentor memegang banyak peserta. Satu peserta punya satu mentor. Akses mentor dibatasi pada peserta dengan `mentor_id` miliknya.

### 3.4 Matriks hak akses

Tanda: ✔ boleh, ✘ tidak boleh, (P2) Phase 2, (P3) Phase 3. "Milik sendiri" untuk peserta, "bimbingan" untuk mentor (peserta dengan `mentor_id` = mentor itu).

| Fitur | Peserta | Mentor |
|-------|---------|--------|
| Login / logout | ✔ | ✔ |
| Lihat bantuan lupa kata sandi di `/login` | ✔ (tamu) | ✔ (tamu) |
| Ubah profil dan kata sandi sendiri | ✔ | ✔ |
| Reset kata sandi peserta | ✘ | ✔ bimbingan |
| Daftarkan, ubah, hapus akun peserta | ✘ | ✔ bimbingan |
| Dashboard | ✔ dashboard peserta | ✔ dashboard mentor |
| Clock-In / Clock-Out dengan foto | ✔ milik sendiri | ✘ |
| Lihat riwayat dan foto kehadiran | ✔ milik sendiri | ✔ bimbingan |
| Ajukan izin/sakit dan unggah bukti | ✔ milik sendiri | ✘ |
| Setujui/tolak izin | ✘ | ✔ bimbingan |
| Reset absensi satu tanggal | ✘ | ✔ bimbingan |
| Isi laporan harian | ✔ hanya hari ini, milik sendiri | ✘ |
| Lihat dan beri feedback laporan harian | ✔ lihat milik sendiri | ✔ bimbingan |
| Rekap dan ekspor CSV/Excel/PDF | ✘ | ✔ bimbingan |
| Pengaturan notifikasi WhatsApp | ✘ | ✔ hanya email di `NOTIFICATION_ADMIN_EMAILS` (gate `manage-notifications`) |
| Membuat dan menilai tugas (P2) | ✘ | ✔ bimbingan |
| Melihat dan mengumpulkan tugas (P2) | ✔ milik sendiri | ✘ |
| Mengelola materi belajar (P2) | ✘ | ✔ |
| Membuka materi belajar (P2) | ✔ materi dari mentornya | ✔ |
| Progress tracking (P3) | ✔ milik sendiri | ✔ bimbingan |

Penegakan: middleware `role:peserta` dan `role:mentor` (`EnsureRole`) di grup route, ditambah pengecekan kepemilikan di controller. Pola ini sudah dipakai di `MonitoringController` dan `AttendanceController::evidence`. Semua fitur baru mengikuti pola yang sama.

### 3.5 Daftar fitur dan prioritas

| ID | Fitur | Phase | Prioritas | Status saat ini |
|----|-------|-------|-----------|-----------------|
| F1 | Login dengan RBAC (`mentor`, `peserta`) | - | - | Sudah ada |
| F2 | Branding dan copywriting login | 1 | Sedang | Sebagian |
| F3 | Bantuan lupa kata sandi di `/login` | 1 | Tinggi | Belum ada |
| F4 | Reset kata sandi peserta oleh mentor | 1 | Tinggi | Belum ada |
| F5 | Dashboard peserta | 1 | Tinggi | Belum ada |
| F6 | Dashboard mentor ("perlu tindakan" + ringkasan hari ini) | 1 | Tinggi | Sebagian (`/mentor/monitoring`) |
| F7 | Absensi dengan foto kamera (check-in dan check-out) | 1 | Tinggi | Clock-In/Out tanpa foto |
| F8 | Riwayat kehadiran dengan foto | 1 | Tinggi | Riwayat tanpa foto |
| F9 | Daily log (peserta) + feedback mentor | 1 | Sedang | Sudah ada. Disempurnakan: jejak reviewer dan tampilan feedback di dashboard. |
| F10 | Izin/sakit, rekap, ekspor, notifikasi WhatsApp | - | - | Sudah ada, tidak diubah |
| F11 | Manajemen tugas (mentor memberi, peserta mengumpulkan, mentor menilai) | 2 | Tinggi | Belum ada |
| F12 | Materi belajar (mentor mengelola, peserta membuka) | 2 | Sedang | Belum ada |
| F13 | Progress tracking (kehadiran, laporan, tugas, materi) | 3 | Sedang | Belum ada |
| F14 | Polish: aksesibilitas, performa, retensi foto, pembersihan data | 3 | Rendah | - |

### 3.6 User flow per fitur

Diagram Mermaid lengkap ada di `03-uiux-dan-erd.md`. Berikut alur dalam bentuk langkah.

**F3 - Bantuan lupa kata sandi**
1. Peserta membuka `/login` dan menekan "Lupa kata sandi?".
2. Blok bantuan terbuka: langkah menghubungi mentor, data yang disiapkan (nama dan email akun).
3. Peserta menghubungi mentor di luar aplikasi (WhatsApp).
4. Pesan bantuan tidak menampilkan data mentor atau peserta mana pun, jadi tidak membuka celah untuk menebak akun.

**F4 - Reset kata sandi oleh mentor**
1. Mentor membuka detail peserta (`/mentor/peserta/{user}`) dan membuka bagian "Reset kata sandi".
2. Mentor menekan tombol reset dan mengonfirmasi.
3. Sistem membuat kata sandi sementara acak, menyimpannya sebagai hash, menandai `must_change_password = true`, dan menghapus semua sesi peserta.
4. Kata sandi sementara ditampilkan **sekali** di layar mentor. Tidak dikirim lewat WhatsApp atau email.
5. Mentor menyampaikan kata sandi itu kepada peserta secara langsung.
6. Peserta login, sistem mengarahkannya ke halaman ganti kata sandi, dan baru setelah berhasil ia dapat memakai fitur lain.

**F7 - Check-in dengan foto**
1. Peserta membuka dashboard atau halaman absensi dan menekan Clock-In.
2. Browser meminta izin kamera. Pratinjau kamera tampil.
3. Peserta menekan "Ambil foto". Pratinjau foto tampil, dengan opsi "Ulangi".
4. Peserta menekan "Kirim Clock-In". Foto dikompres di browser lalu dikirim bersama form.
5. Server memvalidasi foto, menentukan waktu masuk dari jam server (WIB), menghitung terlambat atau tepat waktu, mengunggah foto ke Blob private, lalu menyimpan record.
6. Peserta kembali ke halaman dengan pesan sukses dan foto muncul di riwayat.

**F7 - Check-out dengan foto**: sama dengan check-in. Syaratnya sudah Clock-In dan belum Clock-Out.

**F8 - Riwayat foto**
1. Peserta atau mentor membuka riwayat kehadiran.
2. Tiap baris menampilkan tautan "Foto masuk" dan "Foto pulang".
3. Foto diambil lewat route terotorisasi, bukan URL Blob langsung.

**F9 - Daily log dan feedback**
1. Peserta mengisi kegiatan (min 10 karakter) dan kendala untuk hari ini. Setelah pukul 00:00 WIB laporan tidak bisa diisi (aturan sudah ada).
2. Status laporan `submitted`.
3. Mentor membuka detail peserta atau daftar "menunggu validasi" di dashboard, lalu memilih `approved` atau `revision` dengan catatan.
4. Sistem mencatat reviewer dan waktu. Peserta melihat status dan catatan di halaman laporan dan di dashboard.
5. Jika `revision`, peserta memperbaiki laporan di hari yang sama. Laporan yang sudah `approved` terkunci (aturan sudah ada).

**F11 - Tugas (Phase 2)**: mentor membuat tugas dengan tenggat → peserta melihat → peserta mengumpulkan → mentor menilai (`approved` / `revision`) dengan feedback → peserta merevisi bila perlu.

**F12 - Materi belajar (Phase 2)**: mentor menambah materi (tautan, berkas, atau teks) dan menerbitkannya → peserta membuka daftar dan detail materi.

**F13 - Progress tracking (Phase 3)**: sistem menghitung persentase dari data kehadiran, laporan, tugas, dan materi yang sudah ada, lalu menampilkannya di dashboard.

### 3.7 Functional requirements

**Autentikasi dan akses**
- FR-01: Login dengan email dan kata sandi. Rate limit login (`login`: 20/menit per IP dan 5/menit per email+IP) tetap berlaku.
- FR-02: Setelah login, peserta diarahkan ke dashboard peserta dan mentor ke dashboard mentor.
- FR-03: Akses lintas peran ditolak dengan 403 (`EnsureRole`).
- FR-04: Mentor hanya bisa melihat dan mengubah data peserta dengan `mentor_id` miliknya.
- FR-05: `/login` memuat bantuan lupa kata sandi yang mengarahkan peserta ke mentor.

**Reset kata sandi**
- FR-06: Hanya mentor yang dapat mereset kata sandi, hanya untuk peserta bimbingannya.
- FR-07: Kata sandi sementara dibuat server, acak, minimal 12 karakter, ditampilkan sekali, dan tidak dicatat di log.
- FR-08: Setelah reset, semua sesi peserta dihapus (jika `SESSION_DRIVER=database`) dan `remember_token` dikosongkan.
- FR-09: Selama `must_change_password = true`, peserta hanya dapat membuka halaman profil/ganti kata sandi dan logout.
- FR-10: Kata sandi baru memakai aturan yang sama dengan `ProfileController::password` (min 12, `confirmed`, `different:current_password`).
- FR-11: Kata sandi peserta baru yang dibuat mentor mengikuti aturan panjang yang sama (menutup gap G5).

**Absensi dengan foto**
- FR-12: Clock-In dan Clock-Out wajib menyertakan foto dari kamera. Tanpa foto, request ditolak dengan pesan validasi.
- FR-13: Waktu masuk dan pulang ditentukan server (Asia/Jakarta). Waktu dari browser tidak dipakai.
- FR-14: Server memvalidasi foto: JPEG, ukuran maksimum, dimensi, dan benar-benar gambar. Foto diproses ulang di server (GD) untuk membuang metadata.
- FR-15: Foto disimpan di Vercel Blob private pada folder terpisah (`foto-kehadiran/`). Path disimpan di `attendances`.
- FR-16: Foto hanya bisa dilihat pemiliknya dan mentor pembimbingnya, lewat route terotorisasi dengan header `private, no-store`.
- FR-17: Aturan yang sudah ada tetap berlaku: satu Clock-In dan satu Clock-Out per hari, kunci pada izin/sakit yang sedang pending atau disetujui, perhitungan terlambat dan durasi.
- FR-18: Jika penyimpanan foto gagal, absensi tidak tercatat dan peserta melihat pesan yang bisa diulang. Jika record gagal tersimpan setelah foto terunggah, foto dihapus kembali.
- FR-19: Reset absensi oleh mentor dan penghapusan akun peserta ikut menghapus foto.
- FR-20: Data lama tanpa foto tetap tampil dengan keterangan "Tanpa foto".

**Daily log**
- FR-21: Aturan existing dipertahankan: satu laporan per hari, hanya hari ini, kegiatan 10-5000 karakter, kendala maksimal 2000, terkunci setelah `approved`.
- FR-22: Feedback mentor (`status_validasi` dan `catatan_mentor` maks 500 karakter) mencatat `reviewed_by` dan `reviewed_at`.
- FR-23: Peserta melihat status dan catatan terbaru di dashboard.

**Dashboard**
- FR-24: Dashboard peserta menampilkan status kehadiran hari ini, aksi Clock-In/Out, status laporan hari ini, ringkasan kehadiran, dan feedback terbaru.
- FR-25: Dashboard mentor menampilkan ringkasan hari ini (hadir, terlambat, izin/sakit, belum absen), daftar izin pending, daftar laporan menunggu validasi, dan peserta yang belum absen.

**Phase 2-3**
- FR-26: Tugas dibuat per peserta oleh mentor, dengan tenggat, status, pengumpulan, dan feedback (detail di dokumen 03).
- FR-27: Materi belajar dikelola mentor dan hanya terlihat oleh peserta bimbingannya.
- FR-28: Progress dihitung dari tabel yang ada tanpa mengubah data sumber.

### 3.8 Non-functional requirements

| ID | Kategori | Persyaratan |
|----|----------|-------------|
| NFR-01 | Keamanan | Semua endpoint tulis memakai CSRF Laravel, validasi server-side, dan otorisasi kepemilikan. |
| NFR-02 | Keamanan | Foto dan bukti tidak pernah dilayani dari URL publik. Akses lewat controller dan token Blob di server. |
| NFR-03 | Keamanan | CSP produksi tetap ketat (`script-src 'self'`). Script kamera dimuat dari bundle Vite, tanpa skrip inline. `Permissions-Policy` hanya melonggarkan `camera=(self)`. |
| NFR-04 | Keamanan | Endpoint reset kata sandi dibatasi `throttle` dan tidak menulis kata sandi ke log atau notifikasi. |
| NFR-05 | Privasi | Foto wajah termasuk data pribadi. Peserta diberi tahu tujuan pengambilan foto di halaman absensi. Kebijakan retensi diputuskan mentor (lihat 3.10). |
| NFR-06 | Kinerja | Foto dikompres di browser (target di bawah sekitar 300 KB, lebar maksimum 640 px) agar unggahan cepat di jaringan seluler. |
| NFR-07 | Kompatibilitas | Kamera bekerja di Chrome, Edge, Firefox, dan Safari modern, desktop dan seluler, lewat HTTPS. |
| NFR-08 | Keandalan | Operasi absen tetap atomik (transaksi + `lockForUpdate`, pola yang ada). Unggahan Blob dilakukan di luar transaksi dan dibersihkan jika gagal. |
| NFR-09 | Kompatibilitas data | Semua migrasi bersifat additive (tambah kolom/tabel). Tidak ada `migrate:fresh` di production. Kolom baru nullable atau punya default. |
| NFR-10 | UI | Memakai `layouts.app`, komponen `x-status`, `x-empty`, `x-feedback`, `x-icon`, dan kelas CSS yang ada. Tidak ada warna atau font baru. |
| NFR-11 | Aksesibilitas | Kontrol kamera bisa dipakai lewat keyboard, memakai label teks, dan pesan error dibacakan (`role="alert"` lewat `x-feedback`). |
| NFR-12 | Zona waktu | Semua waktu bisnis memakai Asia/Jakarta. |
| NFR-13 | Pengujian | Setiap fitur baru punya feature test. `php artisan test`, `vendor/bin/pint --test`, dan `npm run build` lulus sebelum deploy. |
| NFR-14 | Operasional | Deploy hanya setelah persetujuan. Migrasi production lewat endpoint Neon langsung, bukan pooled, sesuai README. |

### 3.9 Scope

**Termasuk (In scope)**

- Phase 1: F2-F9 (lihat 3.5).
- Phase 2: F11 dan F12 setelah Phase 1 disetujui dan diuji.
- Phase 3: F13 dan F14.

**Tidak termasuk (Out of scope)**

- Pengiriman email atau reset kata sandi lewat tautan email (SMTP nonaktif).
- Pengiriman kata sandi sementara lewat WhatsApp.
- Perubahan nama role ke `siswa` atau perubahan prefix route.
- Tabel `daily_activities`.
- Pengenalan wajah, verifikasi lokasi GPS, atau deteksi keaslian foto otomatis.
- Aplikasi mobile native dan API publik.
- Sistem kuis, nilai raport, sertifikat.
- Multi-mentor per peserta dan peran admin terpisah.
- Perubahan tema warna, tata letak, atau font.

### 3.10 Asumsi dan pertanyaan terbuka untuk mentor

| # | Pertanyaan | Usulan default |
|---|-----------|----------------|
| Q1 | Bagaimana jika kamera tidak tersedia atau izin ditolak? | Absen tidak bisa dilakukan, peserta diminta mengaktifkan izin kamera atau memakai perangkat lain. Tidak ada unggah dari galeri. Jika mentor mengizinkan pengecualian, mentor memakai fitur reset/koreksi yang sudah ada. |
| Q2 | Berapa lama foto disimpan? | Selama masa PKL peserta. Penghapusan otomatis dibahas di Phase 3 (F14). |
| Q3 | Perlu persetujuan tertulis peserta (atau wali) untuk foto? | Ya, di luar aplikasi. Aplikasi menampilkan pemberitahuan singkat di halaman absensi. |
| Q4 | Apakah kata sandi sementara boleh dibuat mentor sendiri (diketik), bukan acak? | Acak dari server, agar tidak ada kata sandi yang mudah ditebak. |
