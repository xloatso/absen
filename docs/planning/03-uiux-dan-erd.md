# 03 - UI/UX dan ERD

Prinsip: **tampilan existing tidak berubah**. Semua halaman baru memakai `layouts.app` (sidebar kiri 228 px, topbar, area konten maks 1380 px), warna sage/hijau tua (`--accent:#176448`, `--accent-soft:#ecf4ee`, sidebar `#f7f8f7`, aksen aktif `#e6eee8`), font Inter, dan komponen yang sudah ada.

Keterangan notasi: **[ADA]** halaman sudah ada, **[UBAH]** ada dan akan diubah, **[BARU]** belum ada.

## 1. Peta halaman dan navigasi

### 1.1 Tamu

| URL | Nama route | Status | Isi |
|-----|-----------|--------|-----|
| `/login` | `login` | [UBAH] | Form login, branding baru, blok bantuan lupa kata sandi |
| `/` | - | [UBAH] | Redirect: tamu → `login`, peserta → `peserta.dashboard`, mentor → `mentor.dashboard` |

### 1.2 Peserta (`/peserta/...`, middleware `role:peserta`)

| URL | Nama route | Status | Menu sidebar |
|-----|-----------|--------|--------------|
| `/peserta/dashboard` | `peserta.dashboard` | [BARU] P1 | Dashboard |
| `/peserta/absensi` | `peserta.attendance` | [UBAH] P1 (kamera, foto di riwayat) | Absensi |
| `/peserta/absensi/clock-in` (POST) | `peserta.clock-in` | [UBAH] P1 (wajib foto) | - |
| `/peserta/absensi/clock-out` (POST) | `peserta.clock-out` | [UBAH] P1 (wajib foto) | - |
| `/peserta/absensi/izin` (POST) | `peserta.leave` | [ADA] | - |
| `/peserta/absensi/{attendance}/bukti` | `peserta.evidence` | [ADA] | - |
| `/peserta/absensi/{attendance}/foto/{jenis}` | `peserta.photo` | [BARU] P1 | - |
| `/peserta/laporan-harian` | `peserta.daily-logs` | [UBAH] P1 (tampil feedback jelas) | Laporan harian |
| `/peserta/tugas`, `/peserta/tugas/{task}` | `peserta.tasks*` | [BARU] P2 | Tugas |
| `/peserta/materi`, `/peserta/materi/{material}` | `peserta.materials*` | [BARU] P2 | Materi belajar |
| `/peserta/progres` | `peserta.progress` | [BARU] P3 | Progres |
| `/profil` | `profile.edit` | [UBAH] P1 (mode wajib ganti sandi) | Profil & akun |

Urutan sidebar peserta: Dashboard, Absensi, Laporan harian, (P2) Tugas, (P2) Materi belajar, (P3) Progres, Profil & akun.

### 1.3 Mentor (`/mentor/...`, middleware `role:mentor`)

| URL | Nama route | Status | Menu sidebar |
|-----|-----------|--------|--------------|
| `/mentor/dashboard` | `mentor.dashboard` | [BARU] P1 | Dashboard |
| `/mentor/monitoring` | `mentor.monitoring` | [ADA] | Monitoring |
| `/mentor/peserta/{user}` | `mentor.peserta.show` | [UBAH] P1 (foto kehadiran, reset kata sandi) | - |
| `/mentor/peserta` (POST), `/mentor/peserta/{user}` (PATCH, DELETE) | `mentor.peserta.*` | [ADA] (aturan sandi min 12) | - |
| `/mentor/peserta/{user}/password` (PATCH) | `mentor.peserta.password` | [BARU] P1 | - |
| `/mentor/absensi/{attendance}/foto/{jenis}` | `mentor.photo` | [BARU] P1 | - |
| `/mentor/absensi/{attendance}/bukti` | `mentor.evidence` | [ADA] | - |
| `/mentor/absensi/{attendance}` (DELETE), `/verifikasi` (PATCH) | `mentor.attendance.*` | [ADA] (reset ikut hapus foto) | - |
| `/mentor/laporan-harian/{dailyLog}/validasi` (PATCH) | `mentor.daily-logs.validate` | [UBAH] P1 (catat reviewer) | - |
| `/mentor/export-csv`, `/export-excel`, `/export-pdf` | `mentor.export-*` | [ADA] | - |
| `/mentor/notifikasi` | `mentor.notifications` | [ADA] (gate `manage-notifications`) | Notifikasi |
| `/mentor/tugas`, `/mentor/tugas/{task}` | `mentor.tasks*` | [BARU] P2 | Tugas |
| `/mentor/materi` | `mentor.materials*` | [BARU] P2 | Materi belajar |
| `/mentor/progres` | `mentor.progress` | [BARU] P3 | Progres |

Urutan sidebar mentor: Dashboard, Monitoring, (P2) Tugas, (P2) Materi belajar, (P3) Progres, Profil & akun, Notifikasi (jika gate lolos).

### 1.4 Peta navigasi

```mermaid
flowchart TD
    L[/login/] --> R{Role}
    R -->|peserta| PD[Dashboard peserta]
    R -->|mentor| MD[Dashboard mentor]
    PD --> PA[Absensi + kamera]
    PD --> PL[Laporan harian]
    PD --> PP[Profil & akun]
    PD -.P2.-> PT[Tugas]
    PD -.P2.-> PM[Materi belajar]
    PD -.P3.-> PG[Progres]
    MD --> MM[Monitoring]
    MM --> MP[Detail peserta]
    MD --> MP
    MP --> MR[Reset kata sandi]
    MP --> MF[Foto kehadiran]
    MP --> MV[Validasi izin & laporan]
    MD --> MPR[Profil & akun]
    MD -.P2.-> MT[Tugas]
    MD -.P2.-> MMA[Materi belajar]
    MD -.P3.-> MPG[Progres]
```

## 2. Komponen yang dipakai ulang

| Kebutuhan | Komponen / kelas existing |
|-----------|---------------------------|
| Judul halaman | `.page-heading` + `.eyebrow` + `h1` |
| Kartu angka | `dl.metrics > .metric` |
| Dua kolom | `.split` > `.pane.panel` |
| Status | `<x-status :value="..."/>` (nilai baru ditambahkan ke daftar `$labels` bila perlu) |
| Data kosong | `<x-empty title="..." icon="...">` |
| Pesan sukses/error | `<x-feedback/>` |
| Ikon | `<x-icon name="..."/>`. Ikon baru (misalnya `camera`, `key-round`, `rotate-ccw`) wajib didaftarkan di `resources/js/app.js`. |
| Form | `.field`, `.form-grid`, `.stack`, `.toolbar` |
| Tabel | `.table-wrap > table`, `.table-foot` + pagination |
| Bagian yang bisa dibuka | `details.disclosure` |
| Aksi berbahaya | `button.danger` + `data-confirm` pada form (ditangani `app.js`) |

Kelas CSS baru (sedikit, hanya bila belum ada): `.camera` (bingkai video/foto, rasio 4:3, sudut 8px, border `var(--line)`), `.photo-thumb` (miniatur 48 px bundar sudut 6px), `.temp-password` (kotak `mono` dengan latar `--accent-soft`). Semua memakai variabel warna yang ada.

## 3. Spesifikasi halaman baru dan yang diubah

Wireframe berikut berupa teks (low-fidelity). Gaya visual mengikuti halaman existing.

### 3.1 `/login` [UBAH] - branding dan lupa kata sandi

```
+------------------------------+-------------------------------------+
| [logo] Absensi PKL           |                                     |
|                              |   Masuk ke akun                     |
| RUANG KERJA PRAKTIK          |   Gunakan akun yang diberikan       |
| Hadir, belajar, dan          |   oleh mentor PKL.                  |
| berkembang selama PKL.       |                                     |
|                              |   Alamat email  [______________]    |
| Satu tempat untuk absensi,   |   Kata sandi    [__________][Lihat] |
| laporan harian, tugas, dan   |   [ ] Ingat saya                    |
| materi belajar...            |   [        Masuk  ->           ]    |
|                              |                                     |
| Absensi > Laporan > Tugas    |   v Lupa kata sandi?                |
|        > Belajar             |   +-------------------------------+   |
|                              |   | 1. Hubungi mentor pembimbing  |   |
| (i) Akses sesuai peran...    |   | 2. Sebutkan nama dan email    |   |
|                              |   | 3. Mentor memberi sandi       |   |
|                              |   |    sementara; ganti saat      |   |
|                              |   |    login pertama.             |   |
|                              |   +-------------------------------+   |
+------------------------------+-------------------------------------+
```

- Blok bantuan memakai `details.disclosure` (tanpa JavaScript tambahan). Teks kaki lama diganti blok ini.
- Tidak ada input email dan tidak ada route baru, jadi tidak ada risiko enumerasi akun.
- Tagline mengikuti dokumen 01, bagian 2.3. Ikon dan warna tidak berubah.

### 3.2 Dashboard peserta `/peserta/dashboard` [BARU]

```
Dashboard                                         Senin, 14 Desember 2026
Halo, {nama}

[Tepat waktu 12 hari][Terlambat 2 hari][Izin/sakit 1 hari][Laporan 14]

+------------------------------------+  +-----------------------------+
| Kehadiran hari ini      [Status]   |  | Laporan harian hari ini     |
| 08:03:21 WIB                       |  | [Status: Menunggu validasi] |
| Masuk 07:55   Pulang -             |  | Catatan mentor: "..."       |
| [Clock-In] [Clock-Out]  -> /absensi|  | [Isi/ubah laporan ->]       |
+------------------------------------+  +-----------------------------+

Feedback mentor terbaru
| 12 Des | Disetujui | "Bagus, lanjutkan"              |
| 11 Des | Revisi    | "Tambahkan detail pekerjaan"    |
(kosong -> x-empty)

(P2) Tugas mendekati tenggat     (P3) Progres PKL
```

- Tombol Clock-In/Out di dashboard membuka halaman absensi (kamera ada di satu tempat saja).
- Data: `attendances` hari ini, `daily_logs` hari ini, 5 laporan terakhir yang punya `catatan_mentor`, ringkasan `status`.

### 3.3 Dashboard mentor `/mentor/dashboard` [BARU]

```
Dashboard                                         Senin, 14 Desember 2026
Ringkasan peserta bimbingan

[Peserta 12][Hadir 8][Terlambat 2][Izin/sakit 1][Belum absen 1]

+---------------------------------+ +----------------------------------+
| Perlu tindakan                  | | Belum absen hari ini             |
| Izin menunggu keputusan (2)     | | Andi        [Lihat]              |
|  Budi - Sakit - 14 Des [Tinjau] | |                                  |
| Laporan menunggu validasi (5)   | +----------------------------------+
|  Citra - 14 Des        [Tinjau] |
+---------------------------------+
[Buka monitoring lengkap ->]
```

- "Tinjau" menuju `/mentor/peserta/{user}?tanggal=...`, tempat form verifikasi dan validasi yang sudah ada.
- Data hanya peserta dengan `mentor_id` mentor yang login. Query agregat seperti `MonitoringController::index`.
- `/mentor/monitoring` tidak diubah fungsinya.

### 3.4 Absensi dengan kamera `/peserta/absensi` [UBAH]

Kartu "Kehadiran hari ini" tetap. Tombol Clock-In/Out membuka panel kamera di dalam kartu yang sama (bukan halaman baru).

```
Kehadiran hari ini                                   [Status]
08:03:21 WIB   Jadwal 08:00 - 17:00 - Toleransi 15 menit
Masuk 07:55 [foto]    Pulang -

[Clock-In]  [Clock-Out]

--- setelah menekan Clock-In ---
Foto Clock-In
+--------------------------------+
|                                |
|   (pratinjau kamera 4:3)       |
|                                |
+--------------------------------+
[Ambil foto]   [Batal]

--- setelah foto diambil ---
+--------------------------------+
|   (foto hasil jepretan)        |
+--------------------------------+
Waktu dicatat otomatis oleh sistem saat dikirim.
[Kirim Clock-In]  [Ulangi]  [Batal]
```

Status dan perilaku:

| Kondisi | Tampilan |
|---------|----------|
| Menunggu izin kamera | Teks "Mengizinkan akses kamera..." |
| Izin ditolak | `.notice.error`: "Akses kamera ditolak. Aktifkan izin kamera di pengaturan browser lalu coba lagi." + [Coba lagi] |
| Tidak ada kamera | `.notice.error`: "Kamera tidak ditemukan pada perangkat ini." |
| Kamera dipakai aplikasi lain | `.notice.error`: "Kamera sedang dipakai aplikasi lain." |
| Server menolak foto | Pesan validasi dari server di `x-feedback` |
| Sedang mengirim | Tombol berubah "Memproses..." (perilaku `app.js` yang ada) |

- Kamera menyala hanya saat panel terbuka dan dimatikan setelah foto diambil atau dibatalkan.
- Pemberitahuan singkat di bawah kartu: "Foto dipakai sebagai bukti kehadiran dan hanya dapat dilihat olehmu dan mentor."
- Aksesibilitas: tombol punya label teks, fokus berpindah ke tombol "Ambil foto" saat panel terbuka, pesan error memakai `role="alert"`.

Riwayat kehadiran: tambah kolom **Foto**.

| Tanggal | Masuk | Pulang | Status | Izin | Catatan mentor | Foto | Bukti |
|---------|-------|--------|--------|------|----------------|------|-------|
| 14 Des | 07:55 | 17:02 | Tepat waktu | - | - | [thumb masuk] [thumb pulang] | - |
| 10 Nov (data lama) | 08:01 | 17:00 | Tepat waktu | - | - | Tanpa foto | - |

Thumb membuka foto penuh di tab baru lewat route `peserta.photo`. Tampilan mentor identik lewat `mentor.photo`.

### 3.5 Detail peserta (mentor) `/mentor/peserta/{user}` [UBAH]

- Kartu "Kehadiran & izin": tambah foto masuk dan foto pulang untuk tanggal yang dipilih.
- Bagian baru **Reset kata sandi** (`details.disclosure`, di bawah "Reset absensi"):

```
v Reset kata sandi
  +-------------------------------------------------------------+
  | Sistem membuat kata sandi sementara untuk {nama}. Semua     |
  | sesi login peserta akan dikeluarkan dan peserta wajib       |
  | menggantinya saat login berikutnya.                         |
  | [x] Saya yakin ingin mereset kata sandi {nama}              |
  | [ Reset kata sandi ]  (button.danger, data-confirm)         |
  +-------------------------------------------------------------+
```

Setelah reset berhasil, halaman menampilkan `.notice`:

```
Kata sandi sementara untuk {nama}
  [ 7Hq9-mP3xKe2 ]     <- .temp-password, font mono
Catat dan sampaikan langsung kepada peserta. Kata sandi ini hanya
ditampilkan sekali dan tidak dikirim lewat WhatsApp atau email.
```

### 3.6 Halaman wajib ganti kata sandi `/profil` [UBAH]

Bila `must_change_password = true`: tampil `.notice` di atas halaman ("Kata sandi kamu direset oleh mentor. Buat kata sandi baru untuk melanjutkan."), sidebar hanya menampilkan Profil & akun dan Keluar, dan form "Ganti kata sandi" yang sudah ada menjadi fokus. Form profil dan notifikasi tetap tersedia.

### 3.7 Laporan harian [UBAH kecil]

- Halaman peserta menampilkan lencana status (`x-status`) dan kotak "Catatan mentor" yang lebih jelas pada laporan berstatus `revision` atau `approved`.
- Form mentor validasi tidak berubah selain pencatatan reviewer. Teks kecil: "Ditinjau oleh {nama} pada {tanggal}".

### 3.8 Phase 2 - Task Management [BARU]

Peserta `/peserta/tugas`:

```
Tugas
[Filter status v]
| Judul             | Tenggat   | Status        | Aksi     |
| Buat laporan mgg1 | 18 Des    | Belum dikerjakan | Buka   |
| Rancang ERD       | 15 Des    | Menunggu penilaian | Buka |
```

Detail tugas: deskripsi, tenggat, lampiran dari mentor (opsional), form pengumpulan (catatan + berkas opsional), riwayat feedback.

Mentor `/mentor/tugas`:

- Tabel semua tugas bimbingan (filter peserta, status, tenggat) + tombol "Buat tugas".
- Form buat tugas: judul, deskripsi, tenggat, peserta (satu atau beberapa; sistem membuat satu baris `tasks` per peserta).
- Detail tugas: lihat pengumpulan, tombol Setujui / Minta revisi + catatan.

Status tugas: `todo`, `in_progress`, `submitted`, `revision`, `approved`. `x-status` ditambah label: "Belum dikerjakan", "Dikerjakan", "Menunggu penilaian", "Perlu revisi", "Disetujui".

### 3.9 Phase 2 - Learning (materi belajar) [BARU]

Mentor `/mentor/materi`: daftar materi dengan tombol Tambah, Ubah, Terbitkan/Sembunyikan, Hapus. Form: judul, deskripsi, kategori, jenis (`link` / `file` / `text`), isi sesuai jenis.

Peserta `/peserta/materi`: daftar kartu per kategori (hanya materi terbit dari mentornya), pencarian judul, halaman detail.

### 3.10 Phase 3 - Progress Tracking [BARU]

Peserta `/peserta/progres` dan mentor `/mentor/progres`:

```
Progres PKL: {nama}
[Kehadiran 92%][Laporan 85%][Tugas 3/5][Materi 6/10]

Grafik garis/bar sederhana (SVG/CSS, tanpa library) per minggu
Tabel rincian per minggu
```

Rumus (dapat disesuaikan setelah persetujuan mentor):

- Kehadiran = hari tepat waktu atau terlambat ÷ hari kerja berjalan.
- Laporan = laporan terisi ÷ hari kerja berjalan.
- Tugas = tugas `approved` ÷ total tugas.
- Materi = materi dibuka ÷ materi terbit (hanya bila tabel pencatatan materi dibuat).

Mentor melihat tabel semua peserta dengan indikator yang sama.

## 4. User flow dan diagram sistem

### 4.1 Alur login dan RBAC

```mermaid
flowchart TD
    A[Buka /login] --> B[Isi email dan kata sandi]
    B --> C{Kredensial valid?}
    C -->|Tidak| D[Pesan 'Email atau password salah' + rate limit]
    D --> B
    C -->|Ya| E{Role}
    E -->|Bukan mentor/peserta| F[Logout + pesan akses ditolak]
    E -->|mentor| G{must_change_password?}
    E -->|peserta| G
    G -->|Ya| H[/profil: wajib ganti kata sandi/]
    H --> I[Ganti kata sandi] --> G
    G -->|Tidak| J{Role}
    J -->|peserta| K[/peserta/dashboard/]
    J -->|mentor| L[/mentor/dashboard/]
```

### 4.2 Lupa kata sandi dan reset oleh mentor

```mermaid
sequenceDiagram
    actor P as Peserta
    participant L as /login
    actor M as Mentor
    participant S as Server Laravel
    participant DB as PostgreSQL
    P->>L: Buka "Lupa kata sandi?"
    L-->>P: Petunjuk hubungi mentor
    P->>M: Minta reset (WhatsApp, di luar aplikasi)
    M->>S: PATCH /mentor/peserta/{id}/password
    S->>S: Cek role mentor + mentor_id peserta
    S->>DB: Simpan hash sandi acak, must_change_password=true
    S->>DB: Hapus sesi peserta
    S-->>M: Tampilkan sandi sementara sekali
    M->>P: Sampaikan sandi sementara
    P->>S: Login
    S-->>P: Redirect /profil (wajib ganti sandi)
    P->>S: PUT /profil/password
    S->>DB: Simpan sandi baru, must_change_password=false
    S-->>P: Masuk ke dashboard
```

### 4.3 Check-in dengan foto

```mermaid
sequenceDiagram
    actor P as Peserta
    participant B as Browser (app.js)
    participant S as Laravel
    participant BL as Vercel Blob private
    participant DB as PostgreSQL
    P->>B: Tekan Clock-In
    B->>P: Minta izin kamera
    P-->>B: Izinkan
    B->>B: getUserMedia, pratinjau video
    P->>B: Ambil foto
    B->>B: canvas.toBlob JPEG q=0.7
    P->>B: Kirim Clock-In
    B->>S: POST /peserta/absensi/clock-in (foto + CSRF)
    S->>S: Validasi (JPEG, ukuran, dimensi) + proses ulang GD
    S->>BL: PUT foto-kehadiran/uuid.jpg (private)
    BL-->>S: URL private
    S->>DB: Transaksi: lock user, cek duplikat, hitung terlambat, simpan clock_in + foto_clock_in_path
    alt transaksi ditolak
        S->>BL: Hapus foto baru
        S-->>B: Pesan error
    else berhasil
        S-->>B: Redirect + pesan sukses
    end
```

Check-out sama, dengan syarat sudah Clock-In dan belum Clock-Out, serta kolom `foto_clock_out_path`.

### 4.4 Melihat foto kehadiran

```mermaid
sequenceDiagram
    actor U as Peserta / Mentor
    participant S as Laravel
    participant BL as Vercel Blob private
    U->>S: GET .../absensi/{id}/foto/masuk
    S->>S: Pemilik, atau mentor dengan mentor_id sesuai?
    alt tidak berhak
        S-->>U: 403
    else berhak
        S->>BL: GET dengan bearer token
        BL-->>S: Gambar
        S-->>U: image/jpeg inline, Cache-Control private no-store
    end
```

### 4.5 Daily log dan feedback

```mermaid
flowchart TD
    A[Peserta buka Laporan harian] --> B{Sudah approved?}
    B -->|Ya| C[Terkunci, hanya baca]
    B -->|Tidak| D[Isi kegiatan dan kendala]
    D --> E[Simpan: status submitted]
    E --> F[Mentor: dashboard 'menunggu validasi']
    F --> G[Mentor buka detail peserta]
    G --> H{Keputusan}
    H -->|approved| I[Catat reviewer + waktu]
    H -->|revision| J[Catatan revisi + reviewer + waktu]
    I --> K[Peserta lihat status dan catatan]
    J --> K
    K --> L{Masih hari yang sama?}
    L -->|Ya, revision| D
    L -->|Tidak| M[Selesai]
```

### 4.6 Diagram sistem (komponen)

```mermaid
flowchart TB
    subgraph Client[Browser]
        UI[Blade HTML + Tailwind/CSS sage]
        JS[app.js: menu, jam WIB, kamera]
    end
    subgraph App[Laravel 12 di Vercel Container]
        MW[Middleware: auth, role, ForcePasswordChange, SecurityHeaders]
        CT[Controllers: Login, Attendance, DailyLog, Dashboard, Monitoring, Profile]
        SV[Services: EvidenceStorage, NotificationService]
        MD[Models: User, Attendance, DailyLog]
    end
    subgraph Data
        PG[(Neon PostgreSQL)]
        BL[(Vercel Blob private)]
    end
    UI --> MW --> CT --> MD --> PG
    JS --> UI
    CT --> SV --> BL
    SV --> FO[Fonnte WhatsApp]
```

## 5. ERD

### 5.1 ERD Phase 1 (existing + kolom tambahan)

Kolom bertanda `[P1]` ditambahkan di Phase 1. Kolom lain sudah ada di migrasi.

```mermaid
erDiagram
    users ||--o{ users : "mentor_id (mentor membimbing peserta)"
    users ||--o{ attendances : "user_id"
    users ||--o{ daily_logs : "user_id"
    users ||--o{ attendances : "approved_by"
    users ||--o{ daily_logs : "reviewed_by [P1]"
    users ||--o{ notification_deliveries : "user_id"
    attendances ||--o| daily_logs : "attendance_id"

    users {
        bigint id PK
        string name
        string email UK
        timestamp email_verified_at "nullable"
        string password
        string remember_token "nullable"
        string role "default peserta; peserta|mentor"
        string phone "nullable, format 628..."
        time jam_masuk_standar "default 08:00:00"
        time jam_pulang_standar "default 17:00:00"
        int toleransi_menit "default 15"
        bigint mentor_id FK "nullable, nullOnDelete"
        boolean whatsapp_enabled "default false"
        boolean must_change_password "P1, default false"
        timestamp created_at
        timestamp updated_at
    }

    attendances {
        bigint id PK
        bigint user_id FK "cascadeOnDelete"
        date tanggal "UK bersama user_id"
        time clock_in "nullable"
        time clock_out "nullable"
        string status "default alpha; tepat_waktu|terlambat|izin|sakit|alpha"
        int menit_terlambat "default 0"
        int durasi_kerja_menit "nullable"
        string keterangan_izin "nullable"
        string bukti_izin_path "nullable"
        string status_izin "nullable; pending|approved|rejected"
        text catatan_mentor "nullable"
        bigint approved_by FK "nullable, nullOnDelete"
        timestamp approved_at "nullable"
        string ip_clock_in "nullable"
        string ip_clock_out "nullable"
        string foto_clock_in_path "P1, nullable"
        string foto_clock_out_path "P1, nullable"
        timestamp created_at
        timestamp updated_at
    }

    daily_logs {
        bigint id PK
        bigint user_id FK "cascadeOnDelete"
        bigint attendance_id FK "nullable, nullOnDelete"
        date tanggal "UK bersama user_id"
        text kegiatan
        text kendala "nullable"
        string status_validasi "default submitted; submitted|approved|revision"
        text catatan_mentor "nullable"
        timestamp submitted_at "nullable"
        bigint reviewed_by FK "P1, nullable, nullOnDelete"
        timestamp reviewed_at "P1, nullable"
        timestamp created_at
        timestamp updated_at
    }

    notification_deliveries {
        bigint id PK
        bigint user_id FK "cascadeOnDelete"
        string event_key UK
        string channel
        string subject
        text message "nullable"
        string status "default pending"
        string result_code "nullable"
        string provider_id "nullable"
        timestamp processed_at "nullable"
        timestamp created_at
        timestamp updated_at
    }
```

Tabel framework (`sessions`, `cache`, `jobs`, `password_reset_tokens`) tidak digambar. `password_reset_tokens` ada di migrasi bawaan tetapi tidak dipakai, karena reset dilakukan mentor.

### 5.2 Rencana migrasi Phase 1 (additive)

| Migrasi (nama usulan) | Perubahan | `down()` |
|-----------------------|-----------|----------|
| `add_photo_paths_to_attendances_table` | `foto_clock_in_path` string nullable, `foto_clock_out_path` string nullable | drop kedua kolom |
| `add_must_change_password_to_users_table` | `must_change_password` boolean default false | drop kolom |
| `add_review_fields_to_daily_logs_table` | `reviewed_by` foreignId nullable constrained `users` nullOnDelete, `reviewed_at` timestamp nullable | drop FK dan kolom |

Catatan:

- Tidak ada perubahan pada data yang sudah ada. Baris lama berisi `NULL` pada kolom baru dan tampil sebagai "Tanpa foto".
- Tidak ada tabel `daily_activities`.
- Tidak ada tabel `tasks` atau `learning_materials` di Phase 1.
- Tidak ada indeks baru yang dibutuhkan. Query harian memakai unique `(user_id, tanggal)` yang sudah ada.

### 5.3 ERD rencana Phase 2 (`tasks`, `learning_materials`)

```mermaid
erDiagram
    users ||--o{ tasks : "user_id (peserta)"
    users ||--o{ tasks : "created_by (mentor)"
    users ||--o{ tasks : "reviewed_by"
    users ||--o{ learning_materials : "created_by (mentor)"

    tasks {
        bigint id PK
        bigint user_id FK "peserta penerima, cascadeOnDelete"
        bigint created_by FK "mentor pembuat, cascadeOnDelete"
        string judul
        text deskripsi "nullable"
        date tenggat "nullable"
        string status "default todo; todo|in_progress|submitted|revision|approved"
        text catatan_pengumpulan "nullable"
        string lampiran_path "nullable, berkas pengumpulan di Blob"
        timestamp submitted_at "nullable"
        text catatan_mentor "nullable"
        bigint reviewed_by FK "nullable, nullOnDelete"
        timestamp reviewed_at "nullable"
        timestamp created_at
        timestamp updated_at
    }

    learning_materials {
        bigint id PK
        bigint created_by FK "mentor, cascadeOnDelete"
        string judul
        text deskripsi "nullable"
        string kategori "nullable"
        string jenis "link|file|text"
        string url "nullable, untuk jenis link"
        string file_path "nullable, untuk jenis file di Blob"
        text konten "nullable, untuk jenis text"
        boolean is_published "default false"
        timestamp created_at
        timestamp updated_at
    }
```

Keputusan desain Phase 2:

- Satu baris `tasks` per peserta. Mentor yang memberi satu tugas ke banyak peserta membuat beberapa baris. Cara ini membuat status, pengumpulan, dan penilaian per peserta sederhana tanpa tabel penugasan terpisah.
- Hak akses materi: peserta melihat materi dengan `created_by = users.mentor_id` dan `is_published = true`. Tidak ada tabel relasi tambahan.
- Indeks: `tasks(user_id, status)`, `tasks(created_by)`, `learning_materials(created_by, is_published)`.
- Berkas tugas dan materi memakai `EvidenceStorage` yang sudah digeneralisasi (folder `tugas/`, `materi/`).
- Penamaan kolom mengikuti kolom existing berbahasa Indonesia (`tanggal`, `kegiatan`, `catatan_mentor`) sedangkan kolom teknis memakai Inggris (`user_id`, `status`, `created_by`).

### 5.4 Phase 3 (opsional, diputuskan nanti)

Progress dihitung dari tabel yang ada. Bila mentor ingin melacak materi yang sudah dibuka, tambah `learning_material_reads (id, user_id, learning_material_id, read_at, unique(user_id, learning_material_id))`. Tabel ini belum dirancang lebih jauh dan tidak masuk Phase 1-2.
