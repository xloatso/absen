# 02 - Technical Planning

Semua isi bagian "Stack yang berjalan" diambil dari `composer.json`, `package.json`, `vercel.json`, `Dockerfile.vercel`, `config/`, dan kode di `app/`. Bagian "Rencana teknis" adalah usulan dan belum diimplementasikan.

## 1. Ringkasan arsitektur

Aplikasi monolit Laravel. Server merender HTML dengan Blade, browser menjalankan sedikit JavaScript dari bundle Vite. Tidak ada API terpisah dan tidak ada CORS (README: "No separate API host or cross-origin CORS required").

```mermaid
flowchart LR
    B[Browser peserta / mentor] -->|HTTPS| V[Vercel Container<br/>FrankenPHP + Laravel 12]
    V -->|SQL, SSL required| N[(Neon PostgreSQL)]
    V -->|REST, token server-side<br/>akses private| BL[(Vercel Blob private)]
    V -->|HTTP API| F[Fonnte WhatsApp]
    C[Vercel Schedules<br/>weekdays 16:30 WIB] -->|POST /internal/tasks| V
```

## 2. Stack yang berjalan di repo

| Lapisan | Teknologi (versi dari repo) | Alasan pemilihan | Cara kerja di aplikasi ini |
|---------|-----------------------------|------------------|----------------------------|
| Bahasa | PHP `^8.3` (production image PHP 8.4) | Syarat Laravel 12 | `Dockerfile.vercel` memakai `dunglas/frankenphp:1-php8.4-alpine` |
| Framework | Laravel `^12.0` | Auth, validasi, ORM, migrasi, rate limiter, dan test bawaan menghemat kode. Tim sudah memakainya. | Routing di `routes/web.php`, controller di `app/Http/Controllers`, middleware peran `EnsureRole` (alias `role`) |
| Tampilan | Blade + komponen anonim di `resources/views/components` (`x-icon`, `x-status`, `x-empty`, `x-feedback`) | Rendering di server sederhana, cocok untuk aplikasi form dan tabel. Tidak perlu SPA. | Layout `layouts/app.blade.php` (sidebar + topbar) |
| CSS | Tailwind CSS `^4.0.0` lewat `@tailwindcss/vite`, ditambah CSS kustom di `resources/css/app.css` | Tema sage didefinisikan sebagai variabel CSS (`--accent:#176448`) dan kelas komponen (`.panel`, `.metrics`, `.split`, `.table-wrap`, `.status`, `.notice`, `.disclosure`) | Kelas kustom dipakai di hampir semua Blade. Fitur baru memakai kelas yang sama. |
| Font | `@fontsource/inter` `^5.3.1` (self-hosted) | CSP `font-src 'self'` melarang font dari CDN | Diimpor di `app.css` |
| Ikon | `lucide` `^1.89.0` | Ikon SVG ringan, hanya ikon yang diimpor yang masuk bundle | Daftar ikon eksplisit di `resources/js/app.js`. **Ikon baru harus ditambahkan ke daftar itu.** |
| JavaScript | Vanilla JS (ES module) di `resources/js/app.js`, `axios` terpasang lewat `bootstrap.js` | Interaksi kecil: menu mobile, tampil/sembunyikan sandi, jam WIB, konfirmasi form, cegah submit ganda | Tanpa framework JS |
| Bundler | Vite `^7.0.7` + `laravel-vite-plugin` `^2.0.0` | Standar Laravel | `npm run build` menghasilkan `public/build` |
| Database | PostgreSQL di **Neon** (`DB_CONNECTION=pgsql`, `DB_SSLMODE=require`). Lokal dan test: SQLite. | Neon: PostgreSQL terkelola dengan tier gratis dan mode serverless. Cocok untuk Vercel. | Migrasi di `database/migrations`. Session, cache, queue memakai driver `database` di production. |
| Penyimpanan berkas | **Vercel Blob private**, lewat `App\Services\EvidenceStorage` | Filesystem container Vercel tidak persisten. Blob private mencegah berkas diakses tanpa token. | Lihat bagian 3. Tanpa `BLOB_READ_WRITE_TOKEN`, berkas disimpan ke disk lokal (`EVIDENCE_DISK`, default `local`). |
| Hosting | **Vercel** dengan framework `container` (`vercel.json`), region `sin1` | Deploy dari satu Dockerfile, dekat pengguna di Indonesia | Server FrankenPHP dikonfigurasi `Caddyfile`. `APP_TIMEZONE=Asia/Jakarta`, `APP_LOCALE=id`. |
| Jadwal | Vercel Schedules | Tanpa worker permanen | `30 16 * * 1-5` WIB memanggil `POST /internal/tasks` yang dilindungi `CRON_SECRET` |
| Notifikasi | Fonnte (WhatsApp), `FONNTE_DIGEST_ONLY=true` | Email nonaktif karena belum ada SMTP | Satu ringkasan per hari ke grup. Pesan masuk tabel `notification_deliveries`. |
| Ekspor | `barryvdh/laravel-dompdf` `^3.1`, `spatie/simple-excel` `^3.11` | PDF dan XLSX tanpa layanan eksternal | Dipakai `MonitoringController` (CSV, Excel, PDF) |
| Kualitas | PHPUnit `^11.5.50`, Laravel Pint `^1.24`, Playwright `^1.65.2` | Test otomatis dan gaya kode konsisten | `php artisan test`, `vendor/bin/pint --test`, `tests/browser/workflows.spec.js` |

PHP extension yang tersedia di image production: `pdo_pgsql`, `pdo_mysql`, `mbstring`, `intl`, `zip`, `opcache`, `gd`. Ekstensi `gd` dipakai untuk memproses ulang foto di server.

## 3. Cara kerja Vercel Blob private saat ini

`EvidenceStorage` (`app/Services/EvidenceStorage.php`):

1. `store(UploadedFile)`: tanpa token, simpan ke disk lokal folder `bukti-izin`. Dengan token, kirim `PUT https://vercel.com/api/blob/?pathname=bukti-izin/<uuid>.<ext>` dengan header `x-vercel-blob-access: private`, `x-add-random-suffix: 0`, dan bearer token. Hasilnya URL `https://<id>.private.blob.vercel-storage.com/bukti-izin/...`, yang disimpan di kolom `bukti_izin_path`.
2. `download(path)`: bila path bukan `https://`, ambil dari disk lokal. Bila URL Blob, server mengambilnya dengan bearer token lalu meneruskan isinya ke pengguna.
3. `delete(path)`: untuk URL Blob, `POST https://vercel.com/api/blob/delete`.
4. `validateUrl()`: URL dari Blob divalidasi dengan regex yang **hanya** menerima `*.private.blob.vercel-storage.com/bukti-izin/...` sebagai perlindungan SSRF.

Browser tidak pernah menerima URL atau token Blob. Otorisasi dilakukan di `AttendanceController::evidence` (pemilik atau mentor pembimbing).

## 4. Rencana teknis Phase 1

### 4.1 Foto kehadiran di Blob private

Pola yang sama dengan bukti izin, dengan penyesuaian berikut.

| Perubahan | Alasan |
|-----------|--------|
| Tambah folder `foto-kehadiran/` di Blob (path: `foto-kehadiran/<uuid>.jpg`) | Memisahkan foto dari bukti izin |
| Generalisasi `EvidenceStorage`: `store()` menerima nama folder, `validateUrl()` menerima `bukti-izin` atau `foto-kehadiran` | Regex saat ini menolak folder lain (gap G8) |
| Tambah opsi unduh `inline` dengan `Content-Type: image/jpeg` | Saat ini semua unduhan `application/octet-stream` + `attachment`, sehingga foto tidak tampil di `<img>` |
| Foto dilayani lewat route baru `/peserta/absensi/{attendance}/foto/{jenis}` dan `/mentor/absensi/{attendance}/foto/{jenis}` (`jenis` = `masuk` atau `pulang`) | Otorisasi sama dengan `evidence()`. Header `Cache-Control: private, no-store` dan `X-Content-Type-Options: nosniff`. |
| Hapus foto saat `resetAttendance` dan `destroyPeserta` | Menutup gap G6 |
| Unggahan dilakukan **sebelum** transaksi DB, penghapusan kompensasi bila transaksi batal | HTTP ke Blob tidak boleh menahan kunci baris pengguna. Pola penghapusan `DB::afterCommit` sudah dipakai di `storeLeave`. |

Urutan di `clockIn`:

1. Validasi request: `foto` wajib, `image`, `mimes:jpeg,jpg`, `max:1024` (KB), `dimensions:min_width=320,min_height=240,max_width=1920,max_height=1920`.
2. Proses ulang dengan GD (`imagecreatefromstring` → `imagejpeg` kualitas 80) agar metadata EXIF dibuang dan berkas terbukti gambar valid.
3. Unggah ke Blob → dapat URL.
4. Masuk transaksi yang sudah ada (`lockForUpdate`, pengecekan duplikat, hitung terlambat). Simpan `foto_clock_in_path`.
5. Bila transaksi menolak (misalnya sudah Clock-In), hapus foto yang baru diunggah.

`clockOut` memakai urutan yang sama dengan `foto_clock_out_path`.

### 4.2 Kamera di browser

**API yang dipakai: API bawaan browser, tanpa library npm tambahan.**

| API | Fungsi |
|-----|--------|
| `navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 480 } }, audio: false })` | Meminta izin dan membuka kamera depan |
| `<video autoplay playsinline muted>` dengan `video.srcObject = stream` | Pratinjau langsung. `playsinline` dibutuhkan agar iOS Safari tidak membuka layar penuh. |
| `<canvas>` + `drawImage(video, 0, 0, w, h)` | Mengambil satu frame |
| `canvas.toBlob(cb, 'image/jpeg', 0.7)` | Kompresi ke JPEG (target di bawah sekitar 300 KB) |
| `DataTransfer` + `<input type="file">` tersembunyi | Memasukkan blob hasil jepretan ke field `foto` pada form biasa, sehingga pengiriman tetap lewat `POST` form + CSRF yang sudah ada |
| `stream.getTracks().forEach(t => t.stop())` | Mematikan kamera setelah foto diambil atau modal ditutup |

Alasan tanpa library: kebutuhannya satu jepretan JPEG. API di atas didukung semua browser modern, sehingga tidak ada dependensi baru dan tidak ada risiko rantai pasok.

Syarat teknis:

- `getUserMedia` hanya berjalan di **secure context** (HTTPS atau `localhost`). Production Vercel sudah HTTPS. Lokal: `php artisan serve` di `127.0.0.1` atau `localhost` diperbolehkan.
- `SecurityHeaders` saat ini mengirim `Permissions-Policy: camera=()`. Harus diubah menjadi `camera=(self)`. `microphone` dan `geolocation` tetap `()`.
- CSP produksi: `script-src 'self'` (kode kamera ada di bundle, tidak inline). `img-src 'self' data:` mencukupi: pratinjau pakai `canvas.toDataURL` (`data:`), foto riwayat dari origin sendiri. `getUserMedia` dan `video.srcObject` tidak memerlukan perubahan CSP. Bila saat uji ternyata ada pemblokiran, tambahkan `media-src 'self' blob:` secara terbatas.
- Penanganan error: `NotAllowedError` (izin ditolak), `NotFoundError` (tidak ada kamera), `NotReadableError` (dipakai aplikasi lain), `OverconstrainedError` (kamera tidak mendukung batasan). Tiap kasus punya pesan bahasa Indonesia dan tombol "Coba lagi".
- Tombol Kirim nonaktif sampai foto ada. Server tetap memvalidasi, jadi validasi di browser hanya kemudahan.
- Server tidak mempercayai bahwa foto benar-benar berasal dari kamera. Browser bisa dimanipulasi. Foto adalah bukti pendukung bagi mentor, bukan jaminan.

Timestamp otomatis: `clock_in` dan `clock_out` berasal dari `Carbon::now('Asia/Jakarta')` di server, sama seperti sekarang. Waktu ditampilkan berdampingan dengan foto di riwayat. Stempel waktu di atas gambar tidak dibuat karena bisa dipalsukan di sisi klien.

### 4.3 Reset kata sandi oleh mentor

- Route: `PATCH /mentor/peserta/{user}/password` (nama `mentor.peserta.password`), di dalam grup `role:mentor`, dengan `throttle:10,1`.
- Otorisasi: `$user->role === 'peserta' && $user->mentor_id === $request->user()->id` (pola sama dengan `updatePeserta`).
- Isi: buat kata sandi acak 12-16 karakter dengan `Str::password()`. Simpan lewat cast `hashed`. Set `must_change_password = true`, `remember_token = null`. Hapus baris `sessions` untuk peserta itu bila `session.driver === 'database'` (pola dari `ProfileController::password`).
- Tampilkan kata sandi satu kali lewat flash session `temp_password`. Tidak masuk log, tidak masuk `notification_deliveries`.
- Middleware baru `ForcePasswordChange` pada grup `auth`: bila `must_change_password` bernilai true, semua route kecuali `profile.edit`, `profile.password`, dan `logout` diarahkan ke `profile.edit`.
- `ProfileController::password` mengubah `must_change_password` menjadi `false` setelah berhasil.
- Aturan sandi: `storePeserta` dinaikkan dari `min:8` menjadi `min:12` agar sama dengan aturan ganti sandi (gap G5).

### 4.4 Dashboard

- Route baru: `GET /peserta/dashboard` (`peserta.dashboard`) dan `GET /mentor/dashboard` (`mentor.dashboard`).
- Login dan route `/` mengarah ke dashboard masing-masing. Nama route lama (`peserta.attendance`, `mentor.monitoring`) dipertahankan agar tautan, test, dan e2e tidak rusak.
- Query dashboard memakai agregasi seperti `MonitoringController::index` (`selectRaw` + `groupBy`) agar ringan.
- Controller baru: `app/Http/Controllers/Peserta/DashboardController.php` dan `app/Http/Controllers/Mentor/DashboardController.php`.

### 4.5 Daily log

- Controller dan aturan validasi tetap.
- `validateDailyLog` diperluas: mengisi `reviewed_by` dan `reviewed_at`.
- Tambah halaman daftar "menunggu validasi" untuk mentor lewat dashboard (tanpa halaman baru yang terpisah di Phase 1).

### 4.6 Perubahan header keamanan

| Header | Sekarang | Phase 1 |
|--------|----------|---------|
| `Permissions-Policy` | `camera=(), microphone=(), geolocation=()` | `camera=(self), microphone=(), geolocation=()` |
| CSP | Tidak berubah | Tidak berubah, kecuali uji menunjukkan perlu `media-src` |

## 5. Rencana teknis Phase 2-3 (ringkas)

- Phase 2: tabel `tasks` dan `learning_materials` (desain di dokumen 03). Berkas pengumpulan tugas dan materi memakai `EvidenceStorage` yang sudah digeneralisasi (folder `tugas/` dan `materi/`). Pola kontroler sama dengan modul yang ada.
- Phase 3: progress dihitung dengan query agregat dari `attendances`, `daily_logs`, `tasks`. Tabel tambahan hanya dibuat bila materi perlu status "selesai dibaca".

## 6. Lingkungan, konfigurasi, dan operasi

| Hal | Ketentuan |
|-----|-----------|
| Variabel baru | Tidak ada. `BLOB_READ_WRITE_TOKEN` sudah dipakai. |
| Migrasi production | Additive. Dijalankan lewat endpoint Neon langsung, bukan pooled. Tidak memakai `migrate:fresh`. |
| Cadangan | Sebelum migrasi production, buat cadangan/branch Neon. |
| Rollback | Setiap migrasi punya `down()`. Kolom baru nullable sehingga kode lama tetap berjalan bila rollback kode lebih dulu dibanding data. |
| Test | `phpunit.xml`: SQLite `:memory:`, `SESSION_DRIVER=array`. Pengujian penghapusan sesi memakai `config(['session.driver' => 'database'])` bila perlu. |
| Rahasia | Token tidak ditulis ke kode atau log. |

## 7. Risiko teknis

| Risiko | Dampak | Mitigasi |
|--------|--------|----------|
| Izin kamera ditolak atau perangkat tanpa kamera | Peserta tidak bisa absen | Pesan jelas, panduan mengaktifkan izin, keputusan Q1 di dokumen 01 |
| Unggahan ke Blob gagal atau lambat | Absen gagal | Foto kecil (< ~300 KB), timeout 30 detik (sudah ada), pesan bisa diulang, tidak ada record parsial |
| Foto yatim di Blob (record batal setelah unggah) | Berkas tersisa | Hapus kompensasi, hapus saat reset dan hapus akun |
| iOS Safari menolak video tanpa `playsinline` | Pratinjau tidak tampil | Atribut `playsinline muted autoplay` |
| Perubahan `Permissions-Policy` melonggarkan akses | Halaman lain bisa meminta kamera | Hanya `self`. Tidak ada halaman lain yang memanggil kamera. Frame ke luar sudah ditolak (`X-Frame-Options: DENY`, `frame-ancestors 'none'`). |
| Test lama mengharapkan redirect login ke `peserta.attendance` atau `mentor.monitoring` | Test gagal | Test diperbarui bersamaan dengan perubahan redirect |
| Test Clock-In existing tidak mengirim foto | Test gagal | Test diperbarui memakai `UploadedFile::fake()->image()` |
