# GA Manpower Monitor — Aplikasi General Affair (PHP Laravel)

Aplikasi web berbasis **Laravel 13**, **Tailwind CSS v4**, dan **Alpine.js** untuk memetakan manpower General Affair (GA), mengatur jadwal tugas tetap maupun tidak tetap (ad-hoc), memberikan estimasi waktu penanganan, serta memantau status dan **live countdown timer** tiap manpower secara cepat di dashboard.

## Fitur Utama (MVP)

1. **Mapping & Manajemen Manpower (`/manpowers`)**
   - Kelola data staff GA (nama, kode/NIP, divisi/keahlian, nomor HP, warna avatar, status aktif).
2. **Jadwal Tetap / Rutin (`/fixed-schedules`)**
   - Atur tugas rutin harian (`daily`), mingguan (`weekly`), atau bulanan (`monthly`) lengkap dengan jam mulai dan estimasi durasi penanganan (menit).
   - Sinkronisasi tugas harian otomatis maupun manual via tombol **Sinkronkan Jadwal Tetap Hari Ini** atau `php artisan tasks:generate-daily`.
3. **Tugas Tidak Tetap / Ad-Hoc (`/ajax/tasks/adhoc` & `/tasks`)**
   - Berikan tugas insidental secara cepat dari Dashboard beserta perkiraan waktu penanganan dan opsi **Mulai Sekarang**.
4. **Dashboard Kartu Manpower & Live Countdown (`/dashboard`)**
   - Setiap manpower memiliki kartu monitoring yang menampilkan status (`IDLE`, `BERTUGAS`, `MENDEKATI BATAS`, `OVERDUE`), tugas aktif, jam target selesai, dan **countdown timer real-time** (`HH:MM:SS` / `OVERDUE +HH:MM:SS`) yang tersinkronisasi dengan waktu server (`server_now`).
   - Mendukung aturan maksimal 1 tugas `in_progress` per manpower (`409 Conflict` jika masih ada tugas aktif).
5. **Quick Tracking & Filter Instan**
   - Lacak cepat berdasarkan pencarian nama/kode manpower atau judul tugas, filter status (`Bertugas`, `Idle`, `Overdue`), dan filter divisi.

## Cara Menjalankan di Lokal

1. **Siapkan Environment & Database**
   ```bash
   composer install
   npm install
   cp .env.example .env
   php artisan key:generate
   ```
   *(Secara default menggunakan SQLite di `database/database.sqlite` dengan timezone `Asia/Jakarta`.)*

2. **Migrasi & Seed Data Demo**
   ```bash
   php artisan migrate --seed
   ```

3. **Build Asset & Jalankan Server**
   ```bash
   npm run build
   php artisan serve
   ```
   Buka `http://127.0.0.1:8000` di browser.

### Akun Demo
- **Admin:** `admin@ga.test` / `password`
- **Supervisor:** `supervisor@ga.test` / `password`

## Pengujian & Kualitas Kode

```bash
php artisan test
./vendor/bin/pint --test
```

## Dokumentasi Tambahan
- [PRD (Product Requirements Document)](docs/PRD.md)
- [Arsitektur Teknis & Kontrak API](docs/ARCHITECTURE.md)
