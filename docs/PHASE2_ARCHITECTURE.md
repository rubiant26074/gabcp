# Arsitektur Teknis Tahap 2 — GA Manpower & Task Monitoring

Dokumen ini menjadi **Single Source of Truth** untuk implementasi **Tahap 2** aplikasi **GA Manpower & Task Monitoring** di atas codebase Tahap 1 (Laravel 12, PHP 8.2+, Blade + Alpine.js + Tailwind CSS). Spesifikasi dirancang agar `laravel-backend` dan `laravel-frontend` dapat bekerja paralel tanpa konflik kontrak.

---

## 1. Ringkasan Fitur Tahap 2

1. **Workflow & Status Tugas Baru (`TaskStatus`)**: Penambahan status `waiting_approval` dan `revision` dengan mekanisme submit bukti kerja, approval atasan, dan permintaan revisi.
2. **Akun & Portal Khusus Manpower (`/my-tasks`)**: Role `UserRole::Manpower`, penautan `manpowers.user_id`, pembuatan/pembaruan akun login dari form Manpower, redirect login berbasis role, dan UI mobile-first untuk staff lapangan.
3. **Multi-Foto Before & After (`task_evidences`)**: Upload banyak foto sebelum & sesudah beserta deskripsi per foto, disimpan di disk `local` (`task-evidences/{task_id}/...`) dan disajikan melalui route terproteksi `GET /task-evidences/{evidence}/image`.
4. **Antrean Approval Atasan (`/approvals`)**: Halaman review khusus Admin/Supervisor untuk membandingkan galeri Before vs After, mengecek durasi aktual vs estimasi, menyetujui, atau meminta perbaikan, serta pembaruan KPI `tasks_waiting_approval` di Dashboard.

---

## 2. Desain Database & Migrasi

### 2.1 Perubahan Tabel `tasks`
Buat migrasi baru: `database/migrations/2026_11_27_000001_add_approval_columns_to_tasks_table.php`

| Kolom | Tipe | Constraint / Default | Keterangan |
| :--- | :--- | :--- | :--- |
| `submitted_at` | `dateTime` | `nullable`, after `completed_at` | Waktu staff melakukan submit selesai (`in_progress` -> `waiting_approval`) |
| `approved_by` | `foreignId` | `nullable`, `constrained('users')->nullOnDelete()`, after `submitted_at` | ID Admin/Supervisor yang menyetujui |
| `approved_at` | `dateTime` | `nullable`, after `approved_by` | Waktu approval diberikan |
| `rejection_reason` | `text` | `nullable`, after `approved_at` | Alasan revisi dari Admin/Supervisor saat `waiting_approval` -> `revision` |

Index tambahan:
- `index(['status', 'submitted_at'], 'tasks_status_submitted_at_index')` untuk mempercepat query antrean `/approvals` dan hitungan KPI `waiting_approval`.

### 2.2 Perubahan Tabel `manpowers`
Buat migrasi baru: `database/migrations/2026_11_27_000002_add_user_id_to_manpowers_table.php`

| Kolom | Tipe | Constraint / Default | Keterangan |
| :--- | :--- | :--- | :--- |
| `user_id` | `foreignId` | `nullable`, `unique()`, `constrained('users')->nullOnDelete()`, after `id` | Akun login user terkait (1-to-1 opsional) |

### 2.3 Tabel Baru `task_evidences`
Buat migrasi baru: `database/migrations/2026_11_27_000003_create_task_evidences_table.php`

| Kolom | Tipe | Constraint / Default | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `bigIncrements` | Primary Key | - |
| `task_id` | `foreignId` | `constrained('tasks')->cascadeOnDelete()` | Tugas pemilik bukti foto |
| `uploaded_by` | `foreignId` | `nullable`, `constrained('users')->nullOnDelete()` | User pengunggah foto |
| `type` | `string(16)` | Not null (`before` \| `after`) | Kategori bukti foto |
| `file_path` | `string(500)` | Not null | Path relatif pada disk `local` (`task-evidences/{task_id}/...`) |
| `description` | `text` | `nullable` | Keterangan per foto dari staff |
| `created_at` / `updated_at` | `timestamps` | - | - |

Index:
- `index(['task_id', 'type'], 'task_evidences_task_id_type_index')`

### 2.4 ERD Ringkas Tahap 2

```mermaid
erDiagram
    users ||--o| manpowers : "hasOne (user_id)"
    users ||--o{ tasks : "approves (approved_by)"
    manpowers ||--o{ tasks : "assigned (manpower_id)"
    tasks ||--o{ task_evidences : "hasMany (task_id)"
    users ||--o{ task_evidences : "uploads (uploaded_by)"
```

---

## 3. Enums, Models, & State Machine

### 3.1 `App\Enums\TaskStatus`
Tambahkan 2 case baru pada `app/Enums/TaskStatus.php`:

| Case | Value | `label()` | `badgeColor()` | `isFinal()` |
| :--- | :--- | :--- | :--- | :--- |
| `Pending` | `'pending'` | `'Menunggu'` | `'slate'` | `false` |
| `InProgress` | `'in_progress'` | `'Sedang Dikerjakan'` | `'blue'` | `false` |
| `WaitingApproval` | `'waiting_approval'` | `'Menunggu Approval'` | `'amber'` | `false` |
| `Revision` | `'revision'` | `'Perlu Perbaikan'` | `'orange'` | `false` |
| `Completed` | `'completed'` | `'Selesai'` | `'emerald'` | `true` |
| `Cancelled` | `'cancelled'` | `'Dibatalkan'` | `'rose'` | `true` |

> [!NOTE]
> Pastikan `resources/views/components/status-badge.blade.php` mendukung warna `amber` dan `orange` (serta `teal`/`emerald` untuk role badge).

### 3.2 `App\Enums\UserRole`
Tambahkan case baru pada `app/Enums/UserRole.php`:
- `case Manpower = 'manpower';`
- `label()`: `'Manpower / Staff'`
- `badgeColor()`: `'teal'`
- `canManageOperations()`: `false` (tetap `true` hanya untuk `Admin` dan `Supervisor`).

### 3.3 `App\Enums\EvidenceType` (Baru)
File: `app/Enums/EvidenceType.php`
- `case Before = 'before';` (`label()`: `'Before'`)
- `case After = 'after';` (`label()`: `'After'`)

### 3.4 Pembaruan Models
1. **`App\Models\Task`**:
   - Tambahkan ke `#[Fillable([...])]`: `'submitted_at'`, `'approved_by'`, `'approved_at'`, `'rejection_reason'`.
   - Tambahkan ke `casts()`: `'submitted_at' => 'datetime'`, `'approved_at' => 'datetime'`.
   - Relasi baru:
     - `approver(): BelongsTo` (`User::class, 'approved_by'`)
     - `evidences(): HasMany` (`TaskEvidence::class`)
     - `beforeEvidences(): HasMany` (`TaskEvidence::class` where `type = EvidenceType::Before->value`)
     - `afterEvidences(): HasMany` (`TaskEvidence::class` where `type = EvidenceType::After->value`)
   - Scope baru:
     - `scopeWaitingApproval(Builder $query): Builder`
     - `scopeRevision(Builder $query): Builder`
   - Helper durasi aktual (opsional/accessor): `actualDurationMinutes(): ?int` -> jika `started_at` dan `submitted_at` tidak null, hitung `started_at->diffInMinutes($submitted_at)` (atau jika sudah completed tanpa `submitted_at`, gunakan `completed_at`).

2. **`App\Models\Manpower`**:
   - Tambahkan `'user_id'` ke `#[Fillable([...])]`.
   - Relasi baru: `user(): BelongsTo` (`User::class, 'user_id'`).
   - Perbarui `pendingTasks()` atau tambahkan `actionableTasks()` jika diperlukan; `pendingTasks()` tetap `status = pending` agar kompatibel dengan Tahap 1, sedangkan tugas `revision` diambil melalui query eksplisit di portal/service.

3. **`App\Models\User`**:
   - Relasi baru: `manpower(): HasOne` (`Manpower::class, 'user_id'`).
   - Helper baru: `isManpower(): bool` (`return $this->role === UserRole::Manpower;`).

4. **`App\Models\TaskEvidence` (Baru)**:
   - `#[Fillable(['task_id', 'uploaded_by', 'type', 'file_path', 'description'])]`
   - `casts()`: `'type' => EvidenceType::class`
   - Relasi: `task(): BelongsTo`, `uploader(): BelongsTo` (`User::class, 'uploaded_by'`).

---

## 4. Aturan Transisi Status & Action Classes

```mermaid
stateDiagram-v2
    [*] --> pending
    pending --> in_progress : StartTaskAction
    revision --> in_progress : StartTaskAction
    in_progress --> waiting_approval : SubmitTaskForApprovalAction (min 1 before & 1 after)
    waiting_approval --> completed : ApproveTaskAction (Admin/Supervisor)
    waiting_approval --> revision : RejectTaskAction (Admin/Supervisor, wajib reason)
    in_progress --> completed : CompleteTaskAction (Admin/Supervisor bypass)
    pending --> cancelled : CancelTaskAction (Admin/Supervisor)
    in_progress --> cancelled : CancelTaskAction (Admin/Supervisor)
    revision --> cancelled : CancelTaskAction (Admin/Supervisor)
```

### Detail Action Classes (`app/Actions/Task/`)

1. **`StartTaskAction::execute(Task $task): Task`** (Diperbarui)
   - Di dalam `DB::transaction()` + `lockForUpdate()`:
   - Izinkan status awal `TaskStatus::Pending` **atau** `TaskStatus::Revision`. Jika selain keduanya, lempar `TaskConflictException`.
   - Cek tidak ada tugas lain milik `manpower_id` yang berstatus `TaskStatus::InProgress` (`lockForUpdate()`). Jika ada, lempar `TaskConflictException`.
   - Update:
     - `status = TaskStatus::InProgress`
     - `started_at = now()`
     - `target_finish_at = now()->addMinutes($lockedTask->estimated_minutes)`
     - `submitted_at = null`
   - Catatan: `rejection_reason` tetap dipertahankan selama pengerjaan ulang agar staff tetap dapat melihat catatan perbaikan dari atasan.

2. **`SubmitTaskForApprovalAction::execute(Task $task, ?string $notes = null): Task`** (Baru)
   - Di dalam `DB::transaction()` + `lockForUpdate()`:
   - Wajib status saat ini `TaskStatus::InProgress`, jika tidak lempar `TaskConflictException`.
   - Hitung jumlah `beforeEvidences` dan `afterEvidences` pada `$lockedTask`.
   - Jika `beforeCount < 1` atau `afterCount < 1`, lempar `TaskConflictException` dengan pesan: `'Wajib mengunggah minimal 1 foto Before dan 1 foto After sebelum submit.'`.
   - Update:
     - `status = TaskStatus::WaitingApproval`
     - `submitted_at = now()`
     - `notes = ($notes !== null && $notes !== '') ? $notes : $lockedTask->notes`

3. **`ApproveTaskAction::execute(Task $task, User $approver): Task`** (Baru)
   - Di dalam `DB::transaction()` + `lockForUpdate()`:
   - Wajib status saat ini `TaskStatus::WaitingApproval`, jika tidak lempar `TaskConflictException`.
   - Update:
     - `status = TaskStatus::Completed`
     - `approved_by = $approver->id`
     - `approved_at = now()`
     - `completed_at = $lockedTask->submitted_at ?? now()`
     - `rejection_reason = null`

4. **`RejectTaskAction::execute(Task $task, string $rejectionReason): Task`** (Baru)
   - Validasi awal `trim($rejectionReason) !== ''`, jika kosong lempar `TaskConflictException`.
   - Di dalam `DB::transaction()` + `lockForUpdate()`:
   - Wajib status saat ini `TaskStatus::WaitingApproval`, jika tidak lempar `TaskConflictException`.
   - Update:
     - `status = TaskStatus::Revision`
     - `rejection_reason = trim($rejectionReason)`
     - `approved_by = null`
     - `approved_at = null`

5. **`CompleteTaskAction`** & **`CancelTaskAction`**:
   - `CompleteTaskAction` tetap dipertahankan (`in_progress` -> `completed`) khusus untuk Admin/Supervisor yang menyelesaikan langsung dari dashboard.
   - `CancelTaskAction` diperbarui agar dapat membatalkan tugas berstatus `pending`, `in_progress`, atau `revision` (tidak dapat membatalkan `waiting_approval`, `completed`, atau `cancelled`—untuk `waiting_approval`, atasan harus approve atau minta revisi).

---

## 5. Kebijakan Otorisasi (Policies) & Keamanan

### 5.1 `App\Policies\TaskPolicy`
Perbarui method yang ada dan tambahkan method khusus workflow Tahap 2:

| Method | Aturan Otorisasi |
| :--- | :--- |
| `viewAny(User $user)` | `$user->canManageOperations()` |
| `view(User $user, Task $task)` | `$user->canManageOperations() \|\| ($user->isManpower() && $task->manpower?->user_id === $user->id)` |
| `create(User $user)` | `$user->canManageOperations()` |
| `update(User $user, Task $task)` | `$user->canManageOperations()` (untuk aksi admin di dashboard/matrix) |
| `delete(User $user, Task $task)` | `$user->canManageOperations()` |
| `executeAsManpower(User $user, Task $task)` | `$user->isManpower() && $task->manpower?->user_id === $user->id` (untuk `start`, `uploadEvidence`, `deleteEvidence`, `submitForApproval` di `/my-tasks`) |
| `approve(User $user, Task $task)` | `$user->canManageOperations()` |
| `reject(User $user, Task $task)` | `$user->canManageOperations()` |

### 5.2 Keamanan Storage & Penyajian Gambar (`task_evidences`)
- Semua file foto disimpan menggunakan `Storage::disk('local')->putFile("task-evidences/{$task->id}", $file)`.
- File **tidak** berada di `public/storage`, sehingga kebal terhadap akses publik langsung maupun kendala symlink di Windows.
- Akses gambar hanya melalui `GET /task-evidences/{evidence}/image` yang dilindungi middleware `auth` dan `$this->authorize('view', $evidence->task)`.
- Penghapusan evidence (`DELETE /ajax/task-evidences/{evidence}`) hanya diizinkan jika:
  - `$this->authorize('executeAsManpower', $evidence->task)` (atau `canManageOperations()`), **dan**
  - Status tugas saat ini masih `TaskStatus::InProgress` (tidak bisa hapus bukti setelah `waiting_approval` atau `completed`).
  - Menghapus record DB dan file fisik di `Storage::disk('local')->delete($evidence->file_path)`.

### 5.3 Redirect Setelah Login & Proteksi Route
- **`AuthenticatedSessionController::store`**:
  - Setelah `Auth::attempt` dan `$request->session()->regenerate()`:
  - Jika `$request->user()->isManpower()`, arahkan ke `redirect()->route('my-tasks.index')`.
  - Jika `canManageOperations()`, arahkan ke `redirect()->intended(route('dashboard'))`.
- **Route `/` (`home`)**:
  - Jika belum login -> `redirect()->route('login')` (via middleware `auth` atau cek `auth()->user()`).
  - Jika login sebagai `Manpower` -> `redirect()->route('my-tasks.index')`, selain itu `redirect()->route('dashboard')`.
- **Middleware / Policy Check pada Halaman Portal**:
  - `DashboardController`, `ManpowerController`, `FixedScheduleController`, `FixedScheduleMatrixController`, `TaskController`, `ApprovalController`, `SystemResetController` wajib memanggil `$this->authorize(...)` atau cek `$request->user()->canManageOperations()`, sehingga user `Manpower` mendapat `403 Forbidden` jika mencoba membuka URL admin.
  - `MyTaskController` dan `Ajax\MyTaskActionController` memastikan `auth()->user()->isManpower()` dan `auth()->user()->manpower !== null` (abort `403` jika bukan akun manpower aktif).

---

## 6. Pembuatan & Penautan Akun Manpower (`ManpowerController`)

Pada form `manpowers/create.blade.php` dan `manpowers/edit.blade.php` (partial `manpowers/_form.blade.php`), tambahkan bagian **Akun Login Portal Manpower (Opsional)**:
- Input `account_email` (`email`, nullable)
- Input `account_password` (`password`, nullable, min 8 karakter)

Aturan Validasi (`StoreManpowerRequest` & `UpdateManpowerRequest`):
- `account_email`: `['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($manpower?->user_id)]`
- `account_password`:
  - Saat `StoreManpowerRequest`: `['nullable', 'string', 'min:8', 'required_with:account_email']`
  - Saat `UpdateManpowerRequest`: `['nullable', 'string', 'min:8']` — wajib jika `account_email` diisi dan `$manpower->user_id === null`.

Logika di `ManpowerController::store` & `update` (dalam `DB::transaction()`):
1. Jika `$manpower->user` sudah ada:
   - Jika `account_email` diisi: update `name` (sesuai nama manpower), `email`, dan `password` (hanya jika `account_password` diisi).
   - Jika `account_email` dikosongkan pada form edit: pertahankan atau putus tautan? Agar aman dari ketidaksengajaan, di form edit tampilkan email akun tertaut; jika ingin memutus tautan, sediakan checkbox eksplisit `unlink_account` (boolean) yang meng-set `manpower.user_id = null` tanpa menghapus row `users`.
2. Jika `$manpower->user` belum ada dan `account_email` diisi:
   - Buat `User` baru dengan `role = UserRole::Manpower`, `name = $data['name']`, `email = $account_email`, `password = $account_password`.
   - Set `user_id = $user->id` pada `Manpower`.

---

## 7. Kontrak Route, Controller & JSON API

### 7.1 Web Routes (`routes/web.php` di dalam `middleware('auth')`)

| Method | URI | Name | Controller@Method | Akses |
| :--- | :--- | :--- | :--- | :--- |
| `GET` | `/my-tasks` | `my-tasks.index` | `MyTaskController@index` | Manpower |
| `GET` | `/approvals` | `approvals.index` | `ApprovalController@index` | Admin, Supervisor |
| `GET` | `/task-evidences/{evidence}/image` | `task-evidences.image` | `TaskEvidenceController@showImage` | Owner Manpower / Admin / Supervisor |

### 7.2 AJAX / JSON Routes (`prefix('ajax')->name('ajax.')`)

| Method | URI | Name | Controller@Method | Deskripsi |
| :--- | :--- | :--- | :--- | :--- |
| `GET` | `/ajax/my-tasks` | `ajax.my-tasks.index` | `Ajax\MyTaskActionController@index` | Refresh daftar tugas manpower + `server_now` |
| `POST` | `/ajax/my-tasks/{task}/start` | `ajax.my-tasks.start` | `Ajax\MyTaskActionController@start` | Mulai tugas (`pending`/`revision` -> `in_progress`) |
| `POST` | `/ajax/my-tasks/{task}/evidences` | `ajax.my-tasks.evidences.store` | `TaskEvidenceController@store` | Upload multi-foto Before/After + deskripsi |
| `DELETE` | `/ajax/task-evidences/{evidence}` | `ajax.task-evidences.destroy` | `TaskEvidenceController@destroy` | Hapus 1 foto bukti saat `in_progress` |
| `POST` | `/ajax/my-tasks/{task}/submit` | `ajax.my-tasks.submit` | `Ajax\MyTaskActionController@submit` | Submit tugas (`in_progress` -> `waiting_approval`) |
| `POST` | `/ajax/approvals/{task}/approve` | `ajax.approvals.approve` | `Ajax\ApprovalActionController@approve` | Setujui tugas (`waiting_approval` -> `completed`) |
| `POST` | `/ajax/approvals/{task}/reject` | `ajax.approvals.reject` | `Ajax\ApprovalActionController@reject` | Tolak tugas (`waiting_approval` -> `revision`) |

### 7.3 Kontrak Payload Request & Response JSON

#### A. `GET /ajax/my-tasks`
Response `200 OK`:
```json
{
  "server_now": "2026-11-27T09:15:00+07:00",
  "manpower": {
    "id": 3,
    "name": "Budi Santoso",
    "code": "MP-003",
    "division": "Cleaning"
  },
  "active_task": {
    "id": 42,
    "title": "Pembersihan Lobby Utama",
    "description": "Sapu, pel, dan lap kaca pintu masuk",
    "location_name": "Gedung A - Lantai 1",
    "status": "in_progress",
    "estimated_minutes": 45,
    "started_at": "2026-11-27T09:00:00+07:00",
    "target_finish_at": "2026-11-27T09:45:00+07:00",
    "rejection_reason": null,
    "before_evidences": [
      {
        "id": 10,
        "type": "before",
        "image_url": "/task-evidences/10/image",
        "description": "Lantai berdebu sebelum dibersihkan",
        "created_at": "2026-11-27T09:01:12+07:00"
      }
    ],
    "after_evidences": []
  },
  "tasks": [
    {
      "id": 41,
      "title": "Cek Toilet Lantai 2",
      "description": "Pastikan sabun dan tisu terisi",
      "location_name": "Gedung A - Lantai 2",
      "schedule_type": "fixed",
      "status": "revision",
      "scheduled_date": "2026-11-27",
      "scheduled_start_time": "08:00:00",
      "estimated_minutes": 20,
      "rejection_reason": "Foto after kurang jelas, mohon foto ulang area wastafel.",
      "before_evidences": [],
      "after_evidences": []
    }
  ]
}
```
> [!TIP]
> Daftar `tasks` di `/my-tasks` mengembalikan tugas milik manpower dengan `scheduled_date <= today` yang berstatus `pending`, `revision`, `waiting_approval`, serta tugas `completed` hari ini (untuk riwayat singkat hari ini). Tugas `revision` diurutkan paling atas agar langsung terlihat oleh staff.

#### B. `POST /ajax/my-tasks/{task}/start`
- Request: `{}` (kosong)
- Response `200 OK`: `{ "message": "Tugas dimulai.", "server_now": "...", "task": { ... } }`
- Response `409 Conflict` (jika sudah ada tugas `in_progress` lain atau status bukan `pending`/`revision`):
  `{ "message": "Manpower sedang mengerjakan tugas lain. Selesaikan atau batalkan tugas aktif terlebih dahulu." }`

#### C. `POST /ajax/my-tasks/{task}/evidences` (`multipart/form-data`)
- Request fields:
  - `type`: `'before'` | `'after'` (`required`)
  - `photos[]`: array of image files (`required|array|min:1|max:5`, tiap item `image|mimes:jpg,jpeg,png,webp|max:5120`)
  - `descriptions[]`: array of nullable strings (`nullable|array`, tiap item `nullable|string|max:500`)
- Response `201 Created`:
```json
{
  "message": "2 foto bukti berhasil diunggah.",
  "evidences": [
    {
      "id": 11,
      "type": "after",
      "image_url": "/task-evidences/11/image",
      "description": "Lantai sudah bersih dan kering",
      "created_at": "2026-11-27T09:40:00+07:00"
    }
  ]
}
```

#### D. `DELETE /ajax/task-evidences/{evidence}`
- Response `200 OK`: `{ "message": "Foto bukti berhasil dihapus." }`
- Response `409 Conflict` jika tugas bukan `in_progress`: `{ "message": "Foto bukti hanya dapat dihapus saat tugas sedang dikerjakan." }`

#### E. `POST /ajax/my-tasks/{task}/submit`
- Request JSON: `{ "notes": "Opsional catatan tambahan staff" }`
- Response `200 OK`: `{ "message": "Tugas berhasil dikirim untuk approval.", "server_now": "...", "task": { ... } }`
- Response `409 Conflict` jika belum ada min 1 foto `before` & 1 foto `after`:
  `{ "message": "Wajib mengunggah minimal 1 foto Before dan 1 foto After sebelum submit." }`

#### F. `POST /ajax/approvals/{task}/approve`
- Request JSON: `{}`
- Response `200 OK`:
```json
{
  "message": "Tugas disetujui dan ditandai selesai.",
  "server_now": "2026-11-27T10:05:00+07:00",
  "task": {
    "id": 42,
    "status": "completed",
    "approved_by": 1,
    "approved_at": "2026-11-27T10:05:00+07:00",
    "completed_at": "2026-11-27T09:42:00+07:00"
  }
}
```

#### G. `POST /ajax/approvals/{task}/reject`
- Request JSON: `{ "rejection_reason": "Area sudut ruangan masih kotor, harap ulangi." }` (`required|string|min:5|max:1000`)
- Response `200 OK`:
```json
{
  "message": "Tugas dikembalikan untuk perbaikan.",
  "server_now": "2026-11-27T10:06:00+07:00",
  "task": {
    "id": 42,
    "status": "revision",
    "rejection_reason": "Area sudut ruangan masih kotor, harap ulangi."
  }
}
```

#### H. Pembaruan `DashboardMonitoringService::getDashboardPayload()`
Tambahkan pada objek `kpi`:
```json
"kpi": {
  "total_active_manpower": 8,
  "busy_manpower": 3,
  "idle_manpower": 5,
  "tasks_pending": 10,
  "tasks_in_progress": 3,
  "tasks_waiting_approval": 2,
  "tasks_completed_today": 5,
  "tasks_overdue": 1
}
```
Hitung `tasks_waiting_approval` dari `Task::query()->waitingApproval()->count()`.

---

## 8. Pembagian Tugas Paralel (`laravel-backend` vs `laravel-frontend`)

### 8.1 Tanggung Jawab `laravel-backend`
1. **Migrations**:
   - `database/migrations/2026_11_27_000001_add_approval_columns_to_tasks_table.php`
   - `database/migrations/2026_11_27_000002_add_user_id_to_manpowers_table.php`
   - `database/migrations/2026_11_27_000003_create_task_evidences_table.php`
2. **Enums & Models**:
   - `app/Enums/TaskStatus.php` (tambah `WaitingApproval`, `Revision`)
   - `app/Enums/UserRole.php` (tambah `Manpower`)
   - `app/Enums/EvidenceType.php` (baru)
   - `app/Models/Task.php`, `app/Models/Manpower.php`, `app/Models/User.php`
   - `app/Models/TaskEvidence.php` (baru)
3. **Actions**:
   - `app/Actions/Task/StartTaskAction.php` (dukung `pending` & `revision`)
   - `app/Actions/Task/CancelTaskAction.php` (dukung `pending`, `in_progress`, `revision`)
   - `app/Actions/Task/SubmitTaskForApprovalAction.php` (baru)
   - `app/Actions/Task/ApproveTaskAction.php` (baru)
   - `app/Actions/Task/RejectTaskAction.php` (baru)
4. **Requests & Policies**:
   - `app/Policies/TaskPolicy.php` (tambah `executeAsManpower`, `approve`, `reject`, update `view`)
   - `app/Http/Requests/Manpower/StoreManpowerRequest.php` & `UpdateManpowerRequest.php` (validasi `account_email`, `account_password`, `unlink_account`)
   - `app/Http/Requests/Task/StoreTaskEvidenceRequest.php` (baru)
   - `app/Http/Requests/Task/SubmitTaskRequest.php` (baru)
   - `app/Http/Requests/Task/RejectTaskRequest.php` (baru)
5. **Controllers, Services & Routes**:
   - `app/Http/Controllers/Auth/AuthenticatedSessionController.php` (redirect berbasis role)
   - `app/Http/Controllers/ManpowerController.php` (create/update/link akun user manpower)
   - `app/Http/Controllers/MyTaskController.php` (baru)
   - `app/Http/Controllers/ApprovalController.php` (baru)
   - `app/Http/Controllers/TaskEvidenceController.php` (baru: `store`, `destroy`, `showImage`)
   - `app/Http/Controllers/Ajax/MyTaskActionController.php` (baru: `index`, `start`, `submit`)
   - `app/Http/Controllers/Ajax/ApprovalActionController.php` (baru: `approve`, `reject`)
   - `app/Services/DashboardMonitoringService.php` (tambah `tasks_waiting_approval`)
   - `routes/web.php` (daftarkan semua route web & ajax baru + update route `/`)
6. **Seeder / Factory (opsional untuk pengujian)**:
   - Update `database/factories/TaskFactory.php` / `ManpowerFactory.php` jika diperlukan dan buat Feature Tests untuk seluruh alur Tahap 2.

### 8.2 Tanggung Jawab `laravel-frontend`
1. **Komponen & Layout**:
   - `resources/views/components/status-badge.blade.php` (dukung warna `amber`, `orange`, `teal`)
   - `resources/views/layouts/app.blade.php` (navigasi kondisional: menu `Approval` + badge counter untuk Admin/Supervisor; navigasi mobile-first `Tugas Saya` untuk role `Manpower`)
2. **Form Manpower (Akun Login)**:
   - `resources/views/manpowers/_form.blade.php`, `create.blade.php`, `edit.blade.php` (tambahkan section input `account_email`, `account_password`, serta status akun tertaut + checkbox `unlink_account` pada mode edit)
3. **Portal Mobile-First Staff (`My Tasks`)**:
   - `resources/views/my-tasks/index.blade.php` (baru):
     - Header ringkas info manpower & tanggal hari ini
     - Kartu **Tugas Aktif (`in_progress`)** dengan live countdown sinkron `server_now`, zona upload multi-foto **Before** & **After** (preview thumbnail, input deskripsi per foto, tombol hapus foto), catatan opsional, dan tombol **Submit Selesai** (aktif/tervalidasi minimal 1 Before & 1 After)
     - Daftar tugas hari ini dengan prioritas tampilan tugas **`revision`** (alert merah/oranye menampilkan `rejection_reason`), **`pending`** (tombol **Mulai**), **`waiting_approval`**, dan **`completed`**
4. **Antrean Approval Atasan (`/approvals`)**:
   - `resources/views/approvals/index.blade.php` (baru):
     - Daftar kartu/panel tugas `waiting_approval`
     - Info manpower, lokasi, jam mulai, jam submit, dan badge perbandingan **Durasi Aktual vs Estimasi**
     - Galeri foto **Before vs After** berdampingan lengkap dengan deskripsi tiap foto dan modal lightbox preview ukuran penuh
     - Tombol **Setujui** (konfirmasi cepat) dan **Minta Perbaikan** (modal textarea `rejection_reason` wajib)
5. **Pembaruan Dashboard & Detail Tugas**:
   - `resources/views/dashboard/index.blade.php`: tampilkan KPI `tasks_waiting_approval` dengan tautan ke `/approvals`
   - `resources/views/tasks/show.blade.php`: tampilkan galeri Before/After, `submitted_at`, `approved_by`, `approved_at`, dan `rejection_reason` jika ada.
