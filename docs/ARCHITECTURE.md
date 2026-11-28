# Arsitektur Teknis: General Affair (GA) Manpower & Task Monitoring

Dokumen ini menjadi spesifikasi teknis tunggal (*Single Source of Truth*) untuk pengembangan aplikasi **General Affair (GA) Manpower & Task Monitoring** agar tim `laravel-backend`, `laravel-frontend`, `laravel-qa`, dan `laravel-devops` dapat bekerja secara paralel tanpa konflik.

---

## 1. Ringkasan Eksekutif & Tech Stack

Aplikasi ini dirancang untuk memantau ketersediaan staff General Affair (manpower), mengelola jadwal tugas rutin (*fixed schedule*), menugaskan pekerjaan mendadak (*adhoc*), serta memantau progres pengerjaan secara *real-time* menggunakan *live countdown timer* di dashboard supervisor.

### Tech Stack (MVP Cepat, Ringan & Interaktif)
| Komponen | Teknologi | Versi / Catatan |
| :--- | :--- | :--- |
| **Runtime & Package** | PHP, Composer, Node.js | PHP **8.4+**, Composer **2.9+**, Node **24+** |
| **Backend Framework** | **Laravel 12** | Menggunakan struktur Laravel 11/12 yang ramping (`bootstrap/app.php`, `routes/console.php`) |
| **Database** | **SQLite** (default lokal) | Siap migrasi ke **MySQL 8+** / **PostgreSQL 16+** (tanpa query/tipe data spesifik SQLite) |
| **Frontend** | **Laravel Blade + Tailwind CSS + Alpine.js** | Bundled via **Vite**; ideal untuk *live countdown* per kartu, modal *quick-assign*, dan *auto-refresh* tanpa overhead SPA |
| **Authentication** | Laravel Session Auth | Guard `web` berbasis cookie/session + CSRF protection (untuk Admin/Supervisor GA) |
| **Testing** | **Pest PHP** (atau PHPUnit) | Feature test untuk endpoint & state machine, Unit test untuk kalkulasi jadwal & timer |
| **Timezone** | `Asia/Jakarta` (WIB) | Dikonfigurasi di `config/app.php`; pertukaran waktu ke frontend menggunakan format **ISO-8601** |

---

## 2. Struktur Proyek & Design Pattern

Aplikasi menerapkan **Action + Service Pattern** yang ringan, dipadukan dengan **Form Requests**, **Backed Enums**, dan **Policies** agar logika bisnis tidak menumpuk di Controller.

### 2.1 Struktur Direktori Utama
```text
app/
├── Actions/
│   ├── Schedule/
│   │   └── GenerateDailyFixedTasksAction.php   # Generate tugas harian dari fixed_schedules (idempotent)
│   └── Task/
│       ├── CancelTaskAction.php                # Batalkan tugas pending/in_progress
│       ├── CompleteTaskAction.php              # Selesaikan tugas & catat completed_at
│       ├── CreateAdhocTaskAction.php           # Buat tugas mendadak (opsional auto-start)
│       └── StartTaskAction.php                 # Mulai tugas, validasi concurrency, hitung target_finish_at
├── Console/
│   └── Commands/
│       └── GenerateDailyTasksCommand.php       # php artisan tasks:generate-daily {--date=}
├── Enums/
│   ├── ScheduleFrequency.php                   # daily | weekly | monthly
│   ├── TaskScheduleType.php                    # fixed | adhoc
│   ├── TaskStatus.php                          # pending | in_progress | completed | cancelled
│   └── UserRole.php                            # admin | supervisor
├── Http/
│   ├── Controllers/
│   │   ├── Ajax/
│   │   │   ├── DashboardSummaryController.php  # JSON state dashboard untuk polling Alpine.js
│   │   │   ├── ScheduleGenerateController.php  # Trigger manual generate jadwal hari ini
│   │   │   └── TaskActionController.php        # Store adhoc, start, complete, cancel via AJAX
│   │   ├── Auth/
│   │   │   └── AuthenticatedSessionController.php
│   │   ├── DashboardController.php             # Render Blade utama dashboard
│   │   ├── FixedScheduleController.php         # CRUD Jadwal Tetap
│   │   ├── ManpowerController.php              # CRUD Profil Manpower
│   │   └── TaskController.php                  # Riwayat & manajemen daftar tugas
│   └── Requests/
│       ├── FixedSchedule/
│       │   ├── StoreFixedScheduleRequest.php
│       │   └── UpdateFixedScheduleRequest.php
│       ├── Manpower/
│       │   ├── StoreManpowerRequest.php
│       │   └── UpdateManpowerRequest.php
│       └── Task/
│           ├── CompleteTaskRequest.php
│           └── StoreAdhocTaskRequest.php
├── Models/
│   ├── FixedSchedule.php
│   ├── Manpower.php
│   ├── Task.php
│   └── User.php
├── Policies/
│   ├── FixedSchedulePolicy.php
│   ├── ManpowerPolicy.php
│   └── TaskPolicy.php
└── Services/
    └── DashboardMonitoringService.php          # Agregasi kartu manpower, KPI, & auto-check jadwal harian
```

### 2.2 Tanggung Jawab Pattern
1. **Controllers**: Tipis (*thin controllers*). Hanya menerima `FormRequest`, memanggil `Action` atau `Service`, dan mengembalikan `View`, `RedirectResponse`, atau `JsonResponse`.
2. **Actions (`app/Actions`)**: Setiap aksi bisnis memiliki satu kelas dengan method `execute(...)` dan dibungkus `DB::transaction(...)` jika mengubah state kritis.
3. **Services (`app/Services`)**: Digunakan untuk operasi *read/aggregation* kompleks seperti `DashboardMonitoringService::getDashboardPayload()` yang menyusun status real-time tiap manpower (`busy`, `idle`, `inactive`).
4. **Enums (`app/Enums`)**: PHP 8.4 Backed Enums (`string`) dengan helper method `label()` dan `badgeColor()` untuk konsistensi UI dan validasi (`Rule::enum(...)`).
5. **Policies (`app/Policies`)**: Memastikan hanya user terautentikasi dengan role `admin` atau `supervisor` yang dapat memodifikasi manpower, jadwal, dan tugas.

---

## 3. Database Schema (ERD & Detail Kolom)

### 3.1 Entity Relationship Diagram (ERD)

```mermaid
erDiagram
    USERS ||--o{ TASKS : "creates (created_by)"
    MANPOWERS ||--o{ FIXED_SCHEDULES : "has"
    MANPOWERS ||--o{ TASKS : "assigned to"
    FIXED_SCHEDULES ||--o{ TASKS : "generates"

    USERS {
        bigint id PK
        string name
        string email UK
        timestamp email_verified_at
        string password
        string role
        string remember_token
        timestamps created_at_updated_at
    }

    MANPOWERS {
        bigint id PK
        string name
        string code UK
        string division
        string phone
        string avatar_color
        boolean is_active
        text notes
        timestamps created_at_updated_at
        timestamp deleted_at
    }

    FIXED_SCHEDULES {
        bigint id PK
        bigint manpower_id FK
        string title
        text description
        string frequency
        tinyint day_of_week
        tinyint day_of_month
        time start_time
        smallint estimated_minutes
        boolean is_active
        timestamps created_at_updated_at
        timestamp deleted_at
    }

    TASKS {
        bigint id PK
        bigint manpower_id FK
        bigint fixed_schedule_id FK
        bigint created_by FK
        string title
        text description
        string schedule_type
        string status
        date scheduled_date
        time scheduled_start_time
        smallint estimated_minutes
        timestamp started_at
        timestamp target_finish_at
        timestamp completed_at
        text notes
        timestamps created_at_updated_at
    }
```

### 3.2 Detail Kolom, Tipe Data & Indexing

> [!NOTE]
> **Portabilitas Database (SQLite → MySQL/PostgreSQL)**:
> Semua kolom bertipe enumerasi (`role`, `frequency`, `schedule_type`, `status`) disimpan sebagai `string(30)` di database dan di-cast ke PHP Backed Enum di Model Eloquent. Hindari tipe `ENUM` native SQL agar migrasi berjalan identik di SQLite, MySQL, dan PostgreSQL.

#### 1. Tabel `users`
Menyimpan akun Admin/Supervisor GA yang mengakses dashboard monitoring.
| Kolom | Tipe | Constraint / Default | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `bigIncrements` | PK | Primary key |
| `name` | `string(100)` | NOT NULL | Nama lengkap supervisor/admin |
| `email` | `string(150)` | UNIQUE, NOT NULL | Email login |
| `email_verified_at` | `timestamp` | NULLABLE | Verifikasi email |
| `password` | `string` | NOT NULL | Hashed password |
| `role` | `string(30)` | NOT NULL, default `'supervisor'` | `admin` atau `supervisor` |
| `remember_token` | `string(100)` | NULLABLE | Token sesi |
| `created_at`, `updated_at` | `timestamp` | NULLABLE | Timestamps standar |

#### 2. Tabel `manpowers`
Menyimpan profil staff operasional General Affair.
| Kolom | Tipe | Constraint / Default | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `bigIncrements` | PK | Primary key |
| `name` | `string(100)` | NOT NULL | Nama staff GA |
| `code` | `string(30)` | UNIQUE, NOT NULL | NIP / Kode staff (contoh: `GA-001`) |
| `division` | `string(60)` | NOT NULL | Divisi/keahlian (contoh: `Teknisi Listrik`, `Kebersihan`, `Kurir`) |
| `phone` | `string(25)` | NULLABLE | Nomor HP / WhatsApp |
| `avatar_color` | `string(7)` | NOT NULL, default `'#3B82F6'` | Warna hex untuk inisial avatar di kartu dashboard |
| `is_active` | `boolean` | NOT NULL, default `true` | Status aktif bekerja (non-aktif = tidak muncul di board aktif) |
| `notes` | `text` | NULLABLE | Catatan tambahan profil |
| `created_at`, `updated_at` | `timestamp` | NULLABLE | Timestamps standar |
| `deleted_at` | `timestamp` | NULLABLE | Soft delete untuk menjaga integritas histori tugas |

**Index**:
- `UNIQUE (code)`
- `INDEX (is_active, division)`

#### 3. Tabel `fixed_schedules`
Menyimpan template jadwal rutin/tetap yang akan digenerate menjadi `tasks` harian.
| Kolom | Tipe | Constraint / Default | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `bigIncrements` | PK | Primary key |
| `manpower_id` | `foreignId` | FK -> `manpowers.id`, `cascadeOnDelete` | Staff penanggung jawab |
| `title` | `string(150)` | NOT NULL | Judul tugas rutin |
| `description` | `text` | NULLABLE | Detail instruksi tugas |
| `frequency` | `string(20)` | NOT NULL | `daily`, `weekly`, atau `monthly` |
| `day_of_week` | `unsignedTinyInteger` | NULLABLE | `1` (Senin) s/d `7` (Minggu) ISO-8601; wajib jika `frequency = weekly` |
| `day_of_month` | `unsignedTinyInteger` | NULLABLE | `1` s/d `31`; wajib jika `frequency = monthly` |
| `start_time` | `time` | NOT NULL | Jam mulai standar (`HH:MM:SS`) |
| `estimated_minutes` | `unsignedSmallInteger` | NOT NULL | Durasi estimasi pengerjaan (menit, min 1) |
| `is_active` | `boolean` | NOT NULL, default `true` | Apakah jadwal rutin aktif digenerate |
| `created_at`, `updated_at` | `timestamp` | NULLABLE | Timestamps standar |
| `deleted_at` | `timestamp` | NULLABLE | Soft delete |

**Index**:
- `INDEX (is_active, frequency)`
- `INDEX (manpower_id, is_active)`

#### 4. Tabel `tasks`
Menyimpan tugas aktual harian, baik hasil generate dari `fixed_schedules` maupun tugas mendadak (`adhoc`).
| Kolom | Tipe | Constraint / Default | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `bigIncrements` | PK | Primary key |
| `manpower_id` | `foreignId` | FK -> `manpowers.id`, `cascadeOnDelete` | Staff yang mengerjakan |
| `fixed_schedule_id` | `foreignId` | NULLABLE, FK -> `fixed_schedules.id`, `nullOnDelete` | Referensi ke jadwal tetap (NULL jika `adhoc`) |
| `created_by` | `foreignId` | NULLABLE, FK -> `users.id`, `nullOnDelete` | Supervisor yang membuat/assign (NULL jika digenerate sistem) |
| `title` | `string(150)` | NOT NULL | Judul tugas |
| `description` | `text` | NULLABLE | Deskripsi pekerjaan |
| `schedule_type` | `string(20)` | NOT NULL | `fixed` atau `adhoc` |
| `status` | `string(20)` | NOT NULL, default `'pending'` | `pending`, `in_progress`, `completed`, `cancelled` |
| `scheduled_date` | `date` | NOT NULL | Tanggal target pelaksanaan (`YYYY-MM-DD`) |
| `scheduled_start_time` | `time` | NULLABLE | Jam rencana mulai (diisi dari `fixed_schedules.start_time` atau waktu buat adhoc) |
| `estimated_minutes` | `unsignedSmallInteger` | NOT NULL | Estimasi durasi dalam menit |
| `started_at` | `timestamp` | NULLABLE | Waktu aktual tugas dimulai |
| `target_finish_at` | `timestamp` | NULLABLE | Dihitung saat start: `started_at + estimated_minutes` |
| `completed_at` | `timestamp` | NULLABLE | Waktu aktual tugas diselesaikan |
| `notes` | `text` | NULLABLE | Catatan penyelesaian atau alasan pembatalan |
| `created_at`, `updated_at` | `timestamp` | NULLABLE | Timestamps standar |

**Index & Constraint Penting**:
- `UNIQUE (fixed_schedule_id, scheduled_date)` -> **Idempotency Guard**: Di SQLite, MySQL, dan PostgreSQL standar, nilai `NULL` pada `fixed_schedule_id` tidak dianggap duplikat oleh `UNIQUE` index, sehingga tugas `adhoc` (`fixed_schedule_id = NULL`) tetap bisa dibuat berkali-kali di tanggal yang sama, sementara tugas `fixed` dijamin tidak akan pernah ter-generate dua kali pada `scheduled_date` yang sama.
- `INDEX (scheduled_date, status)` -> Optimasi query dashboard harian & riwayat.
- `INDEX (manpower_id, status)` -> Optimasi pengecekan apakah manpower sedang memiliki tugas `in_progress`.

---

## 4. Kontrak Route, Controller & API Payload

Semua route di bawah ini dilindungi middleware `auth` (kecuali halaman login). Endpoint AJAX ditempatkan di bawah prefix `/ajax` dengan middleware `web` + `auth` sehingga memanfaatkan session cookie & `X-CSRF-TOKEN` bawaan Laravel tanpa perlu konfigurasi Sanctum token terpisah.

### 4.1 Web Routes (`routes/web.php`)
| Method | URI | Controller & Method | Nama Route | Fungsi |
| :--- | :--- | :--- | :--- | :--- |
| `GET` | `/` | Redirect -> `/dashboard` | `home` | Entry point |
| `GET` | `/login` | `AuthenticatedSessionController@create` | `login` | Form login |
| `POST` | `/login` | `AuthenticatedSessionController@store` | `login.store` | Proses autentikasi |
| `POST` | `/logout` | `AuthenticatedSessionController@destroy` | `logout` | Keluar sesi |
| `GET` | `/dashboard` | `DashboardController@index` | `dashboard` | Halaman utama Live Monitoring Board |
| `RESOURCE` | `/manpowers` | `ManpowerController` | `manpowers.*` | CRUD Master Staff GA |
| `RESOURCE` | `/fixed-schedules` | `FixedScheduleController` | `fixed-schedules.*` | CRUD Jadwal Tetap |
| `GET` | `/tasks` | `TaskController@index` | `tasks.index` | Daftar & filter riwayat semua tugas |
| `GET` | `/tasks/{task}` | `TaskController@show` | `tasks.show` | Detail tugas |

### 4.2 AJAX / JSON Endpoints (`routes/web.php` prefix `/ajax`)

#### 1. `GET /ajax/dashboard/summary` (`ajax.dashboard.summary`)
Mengambil seluruh state terbaru untuk Alpine.js (dipanggil saat polling berkala tiap 15–30 detik atau setelah mutasi aksi).
- **Query Params Opsional**: `?division=Teknisi&status=busy&search=Budi`
- **Response `200 OK`**:
```json
{
  "server_now": "2026-11-26T10:30:00+07:00",
  "date": "2026-11-26",
  "kpi": {
    "total_active_manpower": 8,
    "busy_manpower": 3,
    "idle_manpower": 5,
    "tasks_pending": 6,
    "tasks_in_progress": 3,
    "tasks_completed_today": 12,
    "tasks_overdue": 1
  },
  "manpowers": [
    {
      "id": 1,
      "name": "Budi Santoso",
      "code": "GA-001",
      "division": "Teknisi Listrik",
      "phone": "081234567890",
      "avatar_color": "#3B82F6",
      "availability": "busy",
      "active_task": {
        "id": 45,
        "title": "Pengecekan Panel Listrik Lantai 2",
        "schedule_type": "fixed",
        "status": "in_progress",
        "estimated_minutes": 45,
        "started_at": "2026-11-26T10:00:00+07:00",
        "target_finish_at": "2026-11-26T10:45:00+07:00"
      },
      "pending_tasks": [
        {
          "id": 48,
          "title": "Ganti Lampu Koridor B",
          "schedule_type": "adhoc",
          "scheduled_start_time": "13:00:00",
          "estimated_minutes": 30
        }
      ],
      "completed_today_count": 2
    }
  ]
}
```

#### 2. `POST /ajax/tasks/adhoc` (`ajax.tasks.adhoc`)
Membuat tugas mendadak (*Quick-Assign* dari modal dashboard).
- **Request Payload** (`StoreAdhocTaskRequest`):
```json
{
  "manpower_id": 1,
  "title": "Perbaikan AC Ruang Meeting Utama",
  "description": "AC tidak dingin sejak pagi",
  "estimated_minutes": 60,
  "scheduled_date": "2026-11-26",
  "auto_start": true
}
```
- **Validasi**: `manpower_id` harus ada & `is_active = true`; `title` wajib max 150; `estimated_minutes` integer min 1 max 1440; `auto_start` boolean.
- **Response `201 Created`**: Mengembalikan objek `task` yang baru dibuat. Jika `auto_start: true` namun manpower sedang memiliki tugas `in_progress`, tugas tetap dibuat dengan status `pending` dan menyertakan flag `"warning": "Manpower sedang mengerjakan tugas lain, tugas dimasukkan ke antrean pending."` (atau mengembalikan `409` jika mode strict dipilih — disarankan **tetap simpan sebagai `pending` + warning** agar supervisor tidak kehilangan input).

#### 3. `POST /ajax/tasks/{task}/start` (`ajax.tasks.start`)
Memulai tugas (`pending` → `in_progress`) dan mengaktifkan countdown timer.
- **Response `200 OK`**:
```json
{
  "message": "Tugas dimulai.",
  "server_now": "2026-11-26T10:30:05+07:00",
  "task": {
    "id": 48,
    "status": "in_progress",
    "started_at": "2026-11-26T10:30:05+07:00",
    "target_finish_at": "2026-11-26T11:00:05+07:00"
  }
}
```
- **Response `409 Conflict`**:
  - Jika status tugas bukan `pending`.
  - Jika manpower yang bersangkutan masih memiliki tugas lain berstatus `in_progress`.

#### 4. `POST /ajax/tasks/{task}/complete` (`ajax.tasks.complete`)
Menyelesaikan tugas (`in_progress` → `completed`).
- **Request Payload** (`CompleteTaskRequest`):
```json
{
  "notes": "Freon sudah ditambah dan suhu kembali normal."
}
```
- **Response `200 OK`**: Mengembalikan `task` dengan `status: "completed"` dan `completed_at`.
- **Response `409 Conflict`**: Jika status tugas bukan `in_progress`.

#### 5. `POST /ajax/tasks/{task}/cancel` (`ajax.tasks.cancel`)
Membatalkan tugas (`pending` atau `in_progress` → `cancelled`).
- **Request Payload**: `{ "notes": "Dibatalkan karena ruangan dipakai rapat mendadak" }` (opsional).
- **Response `200 OK`**: Mengembalikan `task` dengan `status: "cancelled"`.

#### 6. `POST /ajax/schedules/generate-today` (`ajax.schedules.generate-today`)
Memicu `GenerateDailyFixedTasksAction` untuk hari ini secara manual dari tombol **"Generate Jadwal Hari Ini"**.
- **Response `200 OK`**:
```json
{
  "message": "Sinkronisasi jadwal tetap hari ini selesai.",
  "date": "2026-11-26",
  "created_count": 4,
  "skipped_count": 10
}
```

---

## 5. Logika Countdown Timer & Generate Jadwal Tetap

### 5.1 State Machine Tugas
```mermaid
stateDiagram-v2
    [*] --> pending : Generated / Adhoc Created
    pending --> in_progress : StartTaskAction (set started_at & target_finish_at)
    pending --> cancelled : CancelTaskAction
    in_progress --> completed : CompleteTaskAction (set completed_at)
    in_progress --> cancelled : CancelTaskAction
    completed --> [*]
    cancelled --> [*]
```

**Aturan Concurrency (1 Active Task per Manpower)**:
Di dalam `StartTaskAction::execute(Task $task)`:
1. Gunakan `DB::transaction(...)`.
2. Kunci baris tugas milik manpower terkait atau cek ulang keberadaan tugas `in_progress` (`Task::where('manpower_id', $task->manpower_id)->where('status', TaskStatus::InProgress)->lockForUpdate()->exists()`).
3. Jika sudah ada tugas aktif, lemparkan domain exception yang dirender sebagai HTTP `409 Conflict`.

### 5.2 Perhitungan `target_finish_at` & Live Countdown (Alpine.js)

#### Sisi Backend (`StartTaskAction`)
```php
$startedAt = now();
$targetFinishAt = $startedAt->copy()->addMinutes($task->estimated_minutes);

$task->update([
    'status' => TaskStatus::InProgress,
    'started_at' => $startedAt,
    'target_finish_at' => $targetFinishAt,
]);
```

#### Sisi Frontend (`Alpine.js`)
Untuk menghindari ketidaksinkronan jam antara browser client dan server:
1. Saat menerima data dari Blade awal atau `/ajax/dashboard/summary`, simpan `clockOffsetMs = Date.now() - Date.parse(payload.server_now)`.
2. Pada setiap kartu manpower dengan `active_task`, komponen Alpine menjalankan `setInterval(..., 1000)`:
   ```javascript
   const serverNowEstimated = Date.now() - this.clockOffsetMs;
   const diffSeconds = Math.floor((Date.parse(task.target_finish_at) - serverNowEstimated) / 1000);
   ```
3. **Visual State Countdown**:
   - `diffSeconds > 300` (> 5 menit): Badge hijau/biru normal (`00:34:12`).
   - `0 <= diffSeconds <= 300` (<= 5 menit): Badge kuning/amber peringatan (`00:04:59`).
   - `diffSeconds < 0` (melewati target): Status **OVERDUE**, tampilkan selisih keterlambatan dengan tanda plus (`+00:05:20`) berwarna merah.

### 5.3 Logika Generate Jadwal Tetap (`GenerateDailyFixedTasksAction`)

Action `GenerateDailyFixedTasksAction::execute(?CarbonInterface $date = null): array` menerima tanggal target (default: `now()->startOfDay()` sesuai timezone `Asia/Jakarta`).

#### Kriteria Pencocokan Jadwal (`isScheduleDueOnDate`)
Query mengambil `FixedSchedule::with('manpower')->where('is_active', true)->whereHas('manpower', fn ($q) => $q->where('is_active', true))`.
Setiap jadwal dievaluasi terhadap `$date`:
- **`daily`**: Selalu bernilai `true`.
- **`weekly`**: Bernilai `true` jika `(int) $schedule->day_of_week === $date->dayOfWeekIso` (`1` = Senin, ..., `7` = Minggu).
- **`monthly`**:
  - Bernilai `true` jika `(int) $schedule->day_of_month === $date->day`.
  - **Edge Case Akhir Bulan**: Jika `$schedule->day_of_month > $date->daysInMonth` dan `$date->isLastOfMonth()` (misal jadwal tanggal `31` pada bulan Februari dengan 28/29 hari), tetap bernilai `true` agar tugas bulanan tidak terlewati.

#### Idempotency & Mekanisme Trigger
1. **Idempotency**: Sebelum insert, cek apakah kombinasi `(fixed_schedule_id, scheduled_date)` sudah ada di tabel `tasks` (ditambah proteksi `UNIQUE (fixed_schedule_id, scheduled_date)` di database). Jika sudah ada, lewati (*skip*) dan hitung ke `skipped_count`. Jika belum ada, buat `Task` baru dengan `status = pending`, `schedule_type = fixed`, `scheduled_date = $date->toDateString()`, dan `scheduled_start_time = $schedule->start_time`.
2. **Tiga Jalur Eksekusi**:
   - **Scheduled Artisan Command**: `php artisan tasks:generate-daily` didaftarkan di `routes/console.php` untuk berjalan otomatis setiap hari pukul `00:05` WIB.
   - **Auto-Check saat Buka Dashboard**: Di dalam `DashboardMonitoringService`, sebelum mengambil data hari ini, cek cache flag `Cache::has("daily_tasks_generated:{$today}")`. Jika belum ada (misal di environment lokal tanpa cron aktif), jalankan `GenerateDailyFixedTasksAction` lalu simpan flag cache hingga akhir hari (`endOfDay()`).
   - **Tombol Manual**: Supervisor dapat menekan tombol **"Generate Jadwal Hari Ini"** (`POST /ajax/schedules/generate-today`) kapan saja jika baru saja menambahkan jadwal tetap baru di hari yang sama.

---

## 6. Pembagian Kerja Paralel & Standar Testing

### 6.1 Batas Kepemilikan File (Anti-Konflik)
- **`laravel-backend`**:
  - `database/migrations/*`, `database/seeders/*`, `database/factories/*`
  - `app/Enums/*`, `app/Models/*`, `app/Policies/*`
  - `app/Actions/*`, `app/Services/*`, `app/Console/Commands/*`
  - `app/Http/Controllers/*`, `app/Http/Requests/*`, `routes/web.php`, `routes/console.php`
- **`laravel-frontend`**:
  - `resources/views/*` (layout, auth, dashboard, manpowers, fixed-schedules, tasks)
  - `resources/js/*` (Alpine.js components: `dashboardBoard`, `countdownTimer`, `quickAssignModal`)
  - `resources/css/*` & `tailwind.config.js` / `vite.config.js`
  - *Kontrak Data*: `laravel-frontend` hanya bergantung pada struktur JSON pada **Bagian 4.2** dan nama route pada **Bagian 4.1**.

### 6.2 Skenario Test Wajib (Pest PHP / PHPUnit)
1. **Unit Test**:
   - `GenerateDailyFixedTasksAction`: memverifikasi jadwal `daily`, `weekly` (hari cocok vs tidak), `monthly` (termasuk tanggal 31 di bulan Februari), dan jadwal dengan `manpower.is_active = false` tidak ter-generate.
   - Idempotency: menjalankan `GenerateDailyFixedTasksAction` 2x pada tanggal yang sama tidak membuat tugas duplikat.
2. **Feature Test**:
   - Autentikasi: guest diarahkan ke `/login`; user terautentikasi dapat mengakses `/dashboard` dan `/ajax/*`.
   - Start & Countdown: `POST /ajax/tasks/{task}/start` mengubah status menjadi `in_progress` dan mengisi `target_finish_at = started_at + estimated_minutes`.
   - Concurrency Guard: mencoba `start` tugas kedua untuk manpower yang sama saat masih ada tugas `in_progress` mengembalikan `409 Conflict`.
   - Complete & Cancel: transisi status valid (`in_progress` -> `completed`, `pending` -> `cancelled`) dan invalid (`completed` -> `start` mengembalikan `409`).
   - Quick-Assign Adhoc: `POST /ajax/tasks/adhoc` dengan `auto_start: true` otomatis memulai tugas jika manpower idle.
