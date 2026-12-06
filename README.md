<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

# Sistem Absensi & Laporan Harian PKL

Aplikasi manajemen kehadiran, izin/sakit, laporan harian (*daily log*), pemantauan mentor, serta notifikasi otomatis (WhatsApp via Fonnte & email SMTP) untuk peserta Praktik Kerja Lapangan (PKL).

---

## Panduan Setup Lokal

### 1. Clone repository dan instalasi dependensi

```bash
git clone https://github.com/xloatso/absen.git
cd absen
composer install
npm install
```

### 2. Konfigurasi file `.env`

Salin `.env.example` menjadi `.env`:

```bash
cp .env.example .env
```

Di Windows PowerShell, gunakan:

```powershell
Copy-Item .env.example .env
```

Sesuaikan konfigurasi database dan kredensial notifikasi di dalam `.env`:

```dotenv
APP_NAME="Sistem Absensi PKL"
APP_TIMEZONE=Asia/Jakarta

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=absensi_pkl
DB_USERNAME=root
DB_PASSWORD=

QUEUE_CONNECTION=database

MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=email-anda@gmail.com
MAIL_PASSWORD=app-password-gmail
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS="email-anda@gmail.com"
MAIL_FROM_NAME="${APP_NAME}"

FONNTE_TOKEN=token-api-fonnte-anda
```

### 3. Migrasi database dan seeding akun mentor

```bash
php artisan key:generate
php artisan storage:link
php artisan migrate
php artisan db:seed
```

Akun mentor awal:

- **Email:** `mentor@gmail.com`
- **Password:** `digitalrise27`

### 4. Jalankan aplikasi

Untuk mengerjakan tampilan Blade/UI, jalankan perintah berikut di terminal terpisah:

```bash
php artisan serve
npm run dev
```

Untuk menguji pengiriman notifikasi WhatsApp dan email secara langsung, jalankan worker antrean di terminal lain:

```bash
php artisan queue:work
```

## Referensi Route dan Variabel Blade

### A. Alur setelah login

Pengguna diarahkan sesuai peran:

- `role === 'mentor'` → `route('mentor.monitoring')`
- `role === 'peserta'` → `route('peserta.attendance')`

### B. Halaman dan endpoint peserta

Prefix: `/peserta` · Middleware: `auth`, `role:peserta`

| Method | Route name | Path | Kegunaan dan variabel utama |
| --- | --- | --- | --- |
| `GET` | `peserta.attendance` | `/peserta/absensi` | Halaman absensi (`$todayAttendance`, `$history`, `$summary`) |
| `POST` | `peserta.clock-in` | `/peserta/absensi/clock-in` | Submit absen masuk |
| `POST` | `peserta.clock-out` | `/peserta/absensi/clock-out` | Submit absen pulang |
| `POST` | `peserta.leave` | `/peserta/absensi/izin` | Submit pengajuan izin/sakit |
| `GET` | `peserta.daily-logs` | `/peserta/laporan-harian` | Halaman laporan harian (`$logs`, `$todayLog`, `$today`) |
| `POST` | `peserta.daily-logs.store` | `/peserta/laporan-harian` | Simpan laporan harian |

### C. Halaman dan endpoint mentor

Prefix: `/mentor` · Middleware: `auth`, `role:mentor`

| Method | Route name | Path | Kegunaan dan variabel utama |
| --- | --- | --- | --- |
| `GET` | `mentor.monitoring` | `/mentor/monitoring` | Dashboard monitoring (`$pesertaList`, `$rekap`, `$tanggal`) |
| `POST` | `mentor.peserta.store` | `/mentor/peserta` | Daftarkan peserta (`name`, `email`, `password`, `phone`, `jam_masuk_standar`, `jam_pulang_standar`, `toleransi_menit`) |
| `DELETE` | `mentor.peserta.destroy` | `/mentor/peserta/{user}` | Hapus akun peserta bimbingan |
| `PATCH` | `mentor.attendance.verify` | `/mentor/absensi/{attendance}/verifikasi` | Verifikasi kehadiran (`status_verifikasi`, `catatan_mentor`) |
| `PATCH` | `mentor.daily-logs.validate` | `/mentor/laporan-harian/{dailyLog}/validasi` | Validasi laporan harian (`status_validasi`, `catatan_mentor`) |
| `GET` | `mentor.export-csv` | `/mentor/export-csv` | Unduh rekap kehadiran dalam format CSV |

## Jadwal otomatis dan deployment

Sistem menjalankan dua tugas terjadwal pada hari kerja di zona waktu `Asia/Jakarta`:

- **08:15 WIB:** Kirim ringkasan pagi (*morning summary*) kepada mentor.
- **23:50 WIB:** Kirim pengingat pengisian laporan harian kepada peserta.

Setelah aplikasi di-deploy, pasang cron job berikut agar Laravel memeriksa jadwal setiap menit:

```cron
* * * * * cd /path-ke-project-laravel && php artisan schedule:run >> /dev/null 2>&1
```

Untuk memproses antrean notifikasi:

- **VPS/Linux dengan Supervisor:** jalankan `php artisan queue:work` sebagai proses latar belakang yang persisten.
- **Shared hosting tanpa Supervisor:** pasang cron job berikut untuk memproses antrean setiap menit:

```cron
* * * * * cd /path-ke-project-laravel && php artisan queue:work --stop-when-empty >> /dev/null 2>&1
```

## Lisensi

Project ini menggunakan kerangka kerja [Laravel](https://laravel.com/) di bawah lisensi [MIT](https://opensource.org/licenses/MIT).
