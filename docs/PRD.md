# Product Requirements Document (PRD)
# Aplikasi General Affair (GA) Manpower & Task Monitoring

**Versi:** 1.0 (MVP)  
**Tanggal:** 26 November 2026  
**Disusun oleh:** Senior Product Manager (`laravel-pm`)  
**Stack Target:** PHP Laravel (Web Application)

---

## 1. Ringkasan Produk

### 1.1 Latar Belakang & Masalah
Tim General Affair (GA) mengelola berbagai operasional harian fasilitas, pemeliharaan, kebersihan, keamanan, logistik, dan permintaan mendadak (*ad-hoc*) dari berbagai unit kerja. Tanpa sistem pemantauan terpusat:
- Supervisor GA kesulitan mengetahui secara cepat siapa manpower yang sedang bertugas, siapa yang sedang *idle*, dan tugas apa yang sedang dikerjakan saat ini.
- Tugas rutin (jadwal tetap) dan permintaan mendadak (jadwal tidak tetap) sering bertabrakan atau tidak terpantau durasi penanganannya.
- Tidak ada indikator waktu (*countdown*) yang jelas untuk memastikan tugas selesai sesuai estimasi SLA/target waktu.

### 1.2 Visi & Tujuan MVP
Membangun aplikasi web **GA Manpower & Task Monitoring** yang ramping, cepat, dan mudah digunakan untuk:
1. Memetakan (*mapping*) manpower GA beserta pembagian tugas **jadwal tetap** (rutin) dan **jadwal tidak tetap** (ad-hoc).
2. Menentukan **estimasi durasi penanganan** pada setiap tugas sehingga menghasilkan **target waktu selesai** yang terukur.
3. Menyediakan **Dashboard Kartu Manpower** dengan **countdown timer** *real-time* dan indikator peringatan (*warning* / *overdue*).
4. Menyediakan fitur **Quick Tracking** untuk melacak status manpower (`Idle`, `Bertugas`, `Overdue`) dalam hitungan detik.

---

## 2. Persona Pengguna

| Persona | Peran | Deskripsi & Tanggung Jawab | Kebutuhan Utama |
| :--- | :--- | :--- | :--- |
| **Admin / Supervisor GA** | Pengelola & Pemantau | Koordinator/Kepala Tim GA yang mengatur jadwal, membagi tugas ke manpower, memantau progres di dashboard, dan mengevaluasi ketepatan waktu. | - Mapping manpower & area/keahlian.<br>- Membuat jadwal tetap & tugas ad-hoc dengan estimasi durasi.<br>- Memantau semua kartu manpower, countdown, & quick tracking. |
| **Manpower / Staff GA** | Pelaksana Tugas | Petugas lapangan/operasional GA (teknisi, office boy, kurir internal, maintenance, dll.) yang menjalankan tugas. | - Melihat daftar tugas yang ditugaskan kepadanya.<br>- Memulai tugas (`Mulai`) sehingga countdown berjalan.<br>- Menyelesaikan tugas (`Selesai`) dengan catatan singkat jika diperlukan. |

> [!NOTE]
> Pada fase MVP, **Admin/Supervisor GA** memiliki kontrol penuh (termasuk membantu mengubah status tugas jika staff tidak membawa perangkat), sedangkan **Manpower/Staff GA** memiliki akses terfokus pada daftar tugas pribadinya (*My Tasks*) dan pembaruan status pengerjaan.

---

## 3. Ruang Lingkup & Prioritas Fitur

### 3.1 Fitur MVP (Wajib Ada di Rilis v1.0)
1. **Autentikasi & Otorisasi Sederhana (RBAC):** Login email/password dengan 2 role (`supervisor` dan `manpower`).
2. **Master & Mapping Manpower:** CRUD data manpower (Nama, Jabatan/Keahlian, Area/Lokasi, Shift/Jam Kerja, Status Aktif/Non-aktif).
3. **Manajemen Jadwal Tetap (Rutin/Berulang):** Pembuatan template jadwal rutin (Harian, Mingguan, Bulanan) dengan jam mulai terjadwal, manpower penanggung jawab, dan estimasi durasi. Sistem men-generate tugas harian otomatis atau via tombol/scheduler.
4. **Manajemen Tugas Tidak Tetap (Ad-Hoc/Insidental):** Pembuatan tugas mendadak secara cepat dengan pilihan manpower, deskripsi tugas, dan estimasi durasi (menit/jam).
5. **Dashboard Kartu Manpower & Countdown Timer:**
   - Grid kartu per manpower aktif.
   - Menampilkan tugas yang sedang aktif (`in_progress`), waktu target selesai, dan **countdown timer** (`HH:MM:SS`).
   - Indikator status visual: `Idle`, `Bertugas (Normal)`, `Bertugas (Mendekati Batas Waktu)`, dan `Overdue`.
6. **Quick Tracking & Filter Cepat:**
   - Ringkasan metrik atas (*Total Manpower*, *Idle*, *Bertugas*, *Overdue*).
   - Filter instan berdasarkan status (`Semua`, `Idle`, `Bertugas`, `Overdue`), area/shift, dan pencarian teks (nama manpower atau judul tugas).
7. **Eksekusi & Riwayat Tugas:** Aksi perubahan status tugas (`pending` -> `in_progress` -> `completed` / `cancelled`) dan daftar riwayat tugas harian.

### 3.2 Fitur Nice-to-Have (Pasca-MVP / Pengembangan Masa Depan)
- Notifikasi push/WhatsApp/Telegram otomatis saat tugas baru diberikan atau saat *overdue*.
- Upload foto bukti (*before/after*) penyelesaian tugas.
- Analitik & laporan performa SLA bulanan (rata-rata waktu penanganan per manpower, export Excel/PDF).
- Portal *ticketing* mandiri untuk karyawan non-GA mengajukan permintaan.
- Drag-and-drop kalender penjadwalan mingguan.

---

## 4. Alur Pengguna (User Flow)

### 4.1 Alur Pembuatan Tugas & Mapping Manpower (Supervisor)
```mermaid
flowchart LR
    A[Login Supervisor] --> B{Jenis Tugas?}
    B -->|Jadwal Tetap| C[Buka Menu Jadwal Tetap]
    C --> D[Isi Judul, Manpower, Pola: Harian/Mingguan/Bulanan, Jam & Estimasi Durasi]
    D --> E[Simpan Template & Generate Tugas Hari Ini]
    B -->|Jadwal Tidak Tetap / Ad-Hoc| F[Klik '+ Tugas Cepat' di Dashboard]
    F --> G[Pilih Manpower, Isi Judul Tugas & Estimasi Durasi Menit/Jam]
    G --> H[Simpan Tugas -> Status: pending]
```

### 4.2 Alur Eksekusi Tugas & Countdown (Manpower / Supervisor)
```mermaid
flowchart LR
    A[Tugas Status: pending] --> B[Klik 'Mulai Tugas']
    B --> C[Status -> in_progress<br>started_at = NOW<br>target_end_at = started_at + durasi]
    C --> D[Kartu Manpower di Dashboard<br>Menampilkan Countdown Timer]
    D --> E{Kondisi Waktu?}
    E -->|Sisa > 15 menit| F[Badge: Bertugas - Hijau/Biru]
    E -->|Sisa <= 15 menit / 20%| G[Badge: Mendekati Batas - Kuning]
    E -->|Melewati target_end_at| H[Badge: Overdue - Merah & Timer Plus]
    F & G & H --> I[Klik 'Selesai Tugas']
    I --> J[Status -> completed<br>completed_at = NOW<br>Manpower kembali Idle]
```

---

## 5. User Stories & Acceptance Criteria (MVP)

### Epic 1: Manajemen & Mapping Manpower
- **US-1.1:** Sebagai Supervisor GA, saya ingin menambah, mengubah, dan menonaktifkan data manpower beserta area tugas dan jam kerjanya, agar pemetaan tim selalu akurat.
  - **Acceptance Criteria:**
    - Form manpower memiliki field wajib: `Nama Lengkap`, `Role/Keahlian` (mis. Teknisi, Kebersihan, Kurir), `Area Kerja`, `Jam Kerja/Shift` (mis. 08:00 - 17:00), dan `Status Aktif` (boolean).
    - Jika manpower terhubung ke akun login, data akun `users` (role `manpower`) tertaut dengan profil manpower.
    - Manpower yang berstatus non-aktif tidak muncul di Dashboard monitoring aktif maupun pilihan penugasan baru, namun riwayat tugasnya tetap tersimpan.

### Epic 2: Penjadwalan Tetap (Rutin) & Tidak Tetap (Ad-Hoc)
- **US-2.1:** Sebagai Supervisor GA, saya ingin membuat **jadwal tetap** (harian, mingguan, bulanan) untuk tugas rutin dengan jam jadwal dan estimasi durasi, agar tugas berulang tidak perlu diinput manual setiap hari.
  - **Acceptance Criteria:**
    - Supervisor dapat membuat template jadwal rutin dengan: `Judul Tugas`, `Manpower Ditugaskan`, `Frekuensi` (`daily`, `weekly`, `monthly`), `Detail Hari/Tanggal` (untuk weekly: hari Senin–Minggu; untuk monthly: tanggal 1–31), `Jam Mulai Rutin` (`HH:MM`), dan `Estimasi Durasi` (dalam menit, minimal 5 menit).
    - Tugas hari ini yang berasal dari jadwal tetap dapat di-generate secara otomatis oleh Laravel Scheduler (harian pukul 00:05) maupun secara manual melalui tombol **"Generate Tugas Rutin Hari Ini"** (idempoten: tidak membuat duplikat jika untuk tanggal dan template tersebut sudah di-generate).
    - Tugas yang di-generate memiliki `task_type = 'fixed'` dan status awal `pending`.

- **US-2.2:** Sebagai Supervisor GA, saya ingin membuat tugas **jadwal tidak tetap (ad-hoc)** secara cepat dan menugaskannya ke manpower tertentu dengan perkiraan waktu penanganan.
  - **Acceptance Criteria:**
    - Tersedia aksi cepat **"+ Tugas Ad-Hoc"** langsung dari halaman Dashboard maupun halaman Manajemen Tugas.
    - Field wajib: `Judul Tugas`, `Manpower Ditugaskan`, `Estimasi Durasi` (input angka dalam menit atau jam+menit). Field opsional: `Deskripsi/Lokasi`, `Prioritas` (`low`, `normal`, `high`, `urgent`).
    - Tugas tersimpan dengan `task_type = 'ad_hoc'` dan status awal `pending`.
    - Supervisor dapat langsung memilih opsi **"Simpan & Langsung Mulai"** jika tugas bersifat mendadak dan langsung dikerjakan saat itu juga (status langsung `in_progress`).

### Epic 3: Dashboard Kartu Manpower & Countdown Timer
- **US-3.1:** Sebagai Supervisor GA, saya ingin melihat kartu untuk setiap manpower aktif di Dashboard yang menampilkan tugas yang sedang dikerjakan saat ini dan **countdown timer**, agar saya dapat memantau progres secara *real-time*.
  - **Acceptance Criteria:**
    - Setiap manpower aktif direpresentasikan dalam 1 kartu (*Manpower Card*) yang menampilkan:
      1. Nama Manpower, Jabatan/Keahlian, Area, dan Shift.
      2. Badge status manpower saat ini: `Idle` (abu-abu), `Bertugas` (biru/hijau), atau `Overdue` (merah).
      3. Jika sedang bertugas (`in_progress`): Judul tugas, jenis tugas (`Tetap` / `Ad-Hoc`), waktu mulai, target waktu selesai (`HH:MM`), dan **Countdown Timer** (`HH:MM:SS`).
      4. Jika `Idle`: keterangan *"Tidak ada tugas aktif"* serta jumlah tugas `pending` yang mengantre untuk manpower tersebut (jika ada).
    - Countdown timer berjalan mundur setiap detik di sisi klien berdasarkan selisih waktu antara `target_end_at` (dari server) dan waktu saat ini.
    - Terdapat mekanisme *auto-refresh* / sinkronisasi berkala (misal setiap 15–30 detik via polling/Livewire/AJAX) sehingga perubahan status tugas oleh staff langsung tercermin di Dashboard Supervisor tanpa reload halaman manual.

- **US-3.2:** Sebagai Supervisor GA, saya ingin melihat indikator visual yang jelas ketika waktu pengerjaan tugas mendekati batas waktu atau sudah melewati batas waktu (*overdue*).
  - **Acceptance Criteria:**
    - **Normal:** Sisa waktu > ambang batas peringatan -> warna timer/kartu normal (biru/hijau).
    - **Mendekati Batas Waktu (Warning):** Sisa waktu `<= 15 menit` (atau `<= 20%` dari estimasi durasi jika durasi < 60 menit) dan `> 0` -> kartu/badge menampilkan warna kuning/oranye (*Mendekati Batas*).
    - **Overdue:** Waktu saat ini `> target_end_at` -> status badge manpower berubah menjadi `Overdue` (merah), dan timer menampilkan waktu keterlambatan (misal `+00:12:45` atau `-00:12:45 Overdue`).

### Epic 4: Quick Tracking & Filter Cepat
- **US-4.1:** Sebagai Supervisor GA, saya ingin melakukan **Quick Tracking** di Dashboard untuk mengetahui dalam hitungan detik siapa yang sedang `Idle`, `Bertugas`, atau `Overdue` serta mencari nama manpower/tugas tertentu.
  - **Acceptance Criteria:**
    - Bagian atas Dashboard menampilkan 4 kartu ringkasan klik-able (*Summary Counters*): **Total Manpower**, **Idle**, **Bertugas**, dan **Overdue**. Mengklik salah satu counter langsung memfilter grid kartu manpower.
    - Tersedia kolom **Pencarian Cepat** (cari berdasarkan nama manpower, area, atau judul tugas aktif) yang merespons instan tanpa harus pindah halaman.
    - Tersedia filter dropdown berdasarkan `Area/Lokasi` dan `Shift`.
    - Tersedia urutan prioritas tampilan default atau opsi urutkan: manpower `Overdue` dan `Bertugas` dapat diprioritaskan tampil di atas atau sesuai urutan abjad/status.

### Epic 5: Eksekusi Tugas (Manpower & Supervisor)
- **US-5.1:** Sebagai Manpower GA, saya ingin melihat daftar tugas saya hari ini, menekan tombol **Mulai** saat mulai bekerja, dan menekan **Selesai** saat pekerjaan rampung.
  - **Acceptance Criteria:**
    - Halaman/tampilan Manpower hanya menampilkan tugas milik manpower yang sedang login (beserta antrean `pending` dan tugas `in_progress`).
    - Tombol **Mulai** hanya aktif jika manpower tersebut **tidak sedang memiliki tugas `in_progress` lain** (aturan 1 tugas aktif per manpower di MVP agar countdown akurat). Jika masih ada tugas aktif, sistem menampilkan pesan agar menyelesaikan tugas aktif terlebih dahulu.
    - Saat **Mulai** diklik: `status` menjadi `in_progress`, `started_at = now()`, dan `target_end_at = started_at + estimated_duration_minutes`.
    - Saat **Selesai** diklik: `status` menjadi `completed`, `completed_at = now()`, dan sistem mencatat apakah selesai tepat waktu atau terlambat (`is_overdue` / selisih durasi aktual).
    - Supervisor juga dapat menekan tombol **Mulai**, **Selesai**, atau **Batalkan** langsung dari kartu manpower / detail tugas di Dashboard.

---

## 6. Aturan Bisnis (Business Rules)

### 6.1 Transisi Status Tugas (*Task Lifecycle*)
Setiap tugas memiliki status dengan alur transisi yang ketat sebagai berikut:

| Status Awal | Status Tujuan | Aktor yang Diizinkan | Kondisi & Efek Sistem |
| :--- | :--- | :--- | :--- |
| `pending` | `in_progress` | Manpower (pemilik tugas) / Supervisor | Manpower tidak memiliki tugas `in_progress` lain. Mengisi `started_at = now()` dan `target_end_at = now() + estimated_duration_minutes`. |
| `in_progress` | `completed` | Manpower (pemilik tugas) / Supervisor | Mengisi `completed_at = now()`. Menghitung durasi aktual (`actual_duration_minutes`). Manpower kembali berstatus `Idle`. |
| `pending` | `cancelled` | Supervisor | Membatalkan tugas sebelum dikerjakan (wajib/opsional isi alasan pembatalan). |
| `in_progress` | `cancelled` | Supervisor | Membatalkan tugas yang sedang berjalan. Mengisi `cancelled_at = now()`, countdown berhenti, manpower kembali `Idle`. |

> [!IMPORTANT]
> Status `completed` dan `cancelled` bersifat **final** (tidak dapat dikembalikan ke `in_progress` pada fase MVP).

### 6.2 Aturan Satu Tugas Aktif per Manpower (MVP)
- Untuk menjaga kejelasan pemantauan pada **Kartu Manpower** dan akurasi **Countdown Timer**, 1 manpower hanya dapat memiliki **maksimal 1 tugas berstatus `in_progress`** pada satu waktu.
- Manpower dapat memiliki lebih dari 1 tugas berstatus `pending` (sebagai antrean tugas berikutnya).

### 6.3 Mekanisme Perhitungan Countdown Timer
1. **Saat `pending`:** Timer belum berjalan. Sistem hanya menampilkan estimasi durasi (mis. `Estimasi: 45 menit`) dan jam jadwal (jika jadwal tetap).
2. **Saat `in_progress`:**
   - `started_at` dicatat menggunakan waktu server (`Carbon::now()`).
   - `target_end_at = started_at->copy()->addMinutes($task->estimated_duration_minutes)`.
   - Sisa waktu (*remaining seconds*) = `target_end_at->timestamp - now()->timestamp`.
   - Agar bebas dari selisih jam perangkat klien, endpoint/halaman mengirimkan `server_now` dan `target_end_at` (format ISO-8601 / Unix timestamp), lalu JavaScript menghitung `offset` atau selisih detik secara akurat.
3. **Ambang Batas Peringatan (*Warning Threshold*):**
   - Jika `estimated_duration_minutes >= 60`: status visual *Warning* aktif saat sisa waktu `<= 15 menit` (900 detik).
   - Jika `estimated_duration_minutes < 60`: status visual *Warning* aktif saat sisa waktu `<= 20%` dari total durasi estimasi (minimal 3 menit / 180 detik).
4. **Status Overdue:**
   - Jika `remaining_seconds <= 0` dan tugas masih `in_progress`, tugas dianggap **Overdue**.
   - Status di kartu manpower berubah menjadi `Overdue` secara otomatis di UI (tanpa menunggu cron), dan counter menghitung maju waktu keterlambatan (`+MM:SS` / `+HH:MM:SS`).

### 6.4 Perbedaan Jadwal Tetap vs Jadwal Tidak Tetap

| Aspek | Jadwal Tetap (`fixed`) | Jadwal Tidak Tetap (`ad_hoc`) |
| :--- | :--- | :--- |
| **Sumber Data** | Template jadwal rutin (`recurring_schedules`) yang di-generate ke tabel `tasks`. | Langsung dibuat di tabel `tasks`. |
| **Frekuensi** | Berulang: Harian, Mingguan (pilih hari), atau Bulanan (pilih tanggal). | Satu kali (*one-off* / insidental). |
| **Waktu Rencana** | Memiliki `scheduled_time` (misal `07:30`). | Tidak wajib jam terikat; fokus pada eksekusi segera/hari ini. |
| **Kapan Countdown Mulai?** | Tetap mulai saat status berubah menjadi `in_progress` (`started_at`), bukan saat `scheduled_time` (kecuali diklik Mulai). | Mulai saat status berubah menjadi `in_progress` (`started_at`). |

### 6.5 Penentuan Status Manpower pada Dashboard
Status manpower tidak disimpan statis di database, melainkan **dihitung secara dinamis** dari tugas aktifnya saat ini:
- **`Overdue`**: Memiliki tugas `in_progress` dengan `now() > target_end_at`.
- **`Bertugas`**: Memiliki tugas `in_progress` dengan `now() <= target_end_at`.
- **`Idle`**: Tidak memiliki tugas berstatus `in_progress` (meskipun mungkin memiliki tugas `pending` yang belum dimulai).

---

## 7. Kebutuhan Non-Fungsional (NFR)
1. **Performa & Responsivitas:**
   - Dashboard harus memuat data seluruh kartu manpower dalam waktu `< 1 detik` (untuk skala hingga 100 manpower aktif dengan query eager-loading agar bebas N+1 query).
   - Tampilan responsif (*mobile-friendly*) agar Staff/Manpower GA dapat menekan tombol **Mulai** dan **Selesai** langsung dari smartphone di lapangan.
2. **Zona Waktu (*Timezone*):**
   - Seluruh pencatatan waktu (`started_at`, `target_end_at`, `completed_at`, scheduler harian) wajib menggunakan timezone aplikasi yang konsisten (`Asia/Jakarta` / WIB, atau dikonfigurasi di `config/app.php`).
3. **Keamanan:**
   - Proteksi CSRF pada seluruh form/aksi.
   - Otorisasi berbasis Laravel Policy/Middleware: user dengan role `manpower` dilarang mengakses menu manajemen manpower, pembuatan jadwal, atau mengubah status tugas milik manpower lain.
4. **Kesiapan Pengembangan Masa Depan:**
   - Struktur database memisahkan template jadwal rutin (`recurring_schedules`) dengan instance tugas harian (`tasks`) agar riwayat performa dan SLA tetap utuh meskipun template diubah atau dihapus (*soft deletes*).

---

## 8. Metrik Keberhasilan MVP
- **Waktu Tracking:** Supervisor dapat mengetahui status seluruh manpower (`Idle`/`Bertugas`/`Overdue`) dan detail tugas aktif dalam `< 5 detik` setelah membuka Dashboard.
- **Akurasi Timer:** Selisih countdown timer antar browser/perangkat maksimal `<= 2 detik`.
- **Adopsi Alur:** 100% tugas rutin harian dan tugas ad-hoc tercatat estimasi durasinya serta melewati siklus `pending -> in_progress -> completed`.
