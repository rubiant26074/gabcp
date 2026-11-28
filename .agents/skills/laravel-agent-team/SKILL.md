---
name: laravel-agent-team
description: >-
  Orkestrasi tim sub-agent spesialis untuk memproduksi aplikasi web berbasis PHP Laravel
  secara kolaboratif (PM, Architect, Backend, Frontend, QA & Security, DevOps).
  Gunakan skill ini saat memulai atau mengelola proyek aplikasi Laravel multi-agent.
---

# Tim Sub-Agent Produksi Aplikasi PHP Laravel

Skill ini mendefinisikan struktur tim, peran, dan alur kolaborasi antar sub-agent spesialis untuk membangun aplikasi web PHP Laravel dari nol hingga siap produksi.

## Daftar Sub-Agent Spesialis

| Nama Agent | Peran | Fokus Utama |
| :--- | :--- | :--- |
| `laravel-pm` | Product Manager & Tech Writer | PRD, User Stories, Acceptance Criteria, prioritas MVP, dan dokumentasi (`README.md`). |
| `laravel-architect` | Software Architect & Tech Lead | Arsitektur Laravel, ERD/skema database, kontrak API/route, RBAC, dan review teknis. |
| `laravel-backend` | Senior Backend & DB Engineer | Migrations, Models, Eloquent, Form Requests, Services/Actions, Controllers, Auth, Queues. |
| `laravel-frontend` | Senior Frontend & UI/UX Engineer | Blade/Livewire/Inertia, Tailwind CSS, Vite, Alpine.js, aksesibilitas, dan integrasi UI. |
| `laravel-qa` | QA Engineer & Security Auditor | Pest/PHPUnit tests, Pint, Larastan, audit keamanan OWASP, dan verifikasi Acceptance Criteria. |
| `laravel-devops` | DevOps & Deployment Engineer | Docker, Nginx/PHP-FPM, Redis/Supervisor, CI/CD (GitHub Actions), dan optimasi produksi. |

## Alur Kerja Kolaborasi (Workflow)

1. **Fase Perencanaan & Spesifikasi**
   - Jalankan `laravel-pm` untuk menyusun PRD, daftar fitur MVP, dan Acceptance Criteria.
   - Jalankan `laravel-architect` untuk membaca PRD lalu merancang arsitektur, ERD, dan kontrak API/route.

2. **Fase Fondasi & Implementasi Paralel**
   - Jalankan `laravel-devops` untuk menyiapkan environment (Docker / `.env.example` / CI skeleton).
   - Jalankan `laravel-backend` untuk mengimplementasikan migrasi, model, business logic, dan endpoint/controller.
   - Setelah kontrak route/data tersedia, jalankan `laravel-frontend` secara paralel untuk membangun tampilan & komponen UI.

3. **Fase Verifikasi, Keamanan & Rilis**
   - Jalankan `laravel-qa` untuk menulis dan mengeksekusi test (Pest/PHPUnit), Pint/Larastan, serta audit keamanan.
   - Jika `laravel-qa` menemukan bug atau celah keamanan, kirim temuan ke `laravel-backend` atau `laravel-frontend` menggunakan `send_message` untuk diperbaiki, lalu verifikasi ulang.
   - Jalankan `laravel-devops` dan `laravel-pm` untuk finalisasi pipeline deployment dan dokumentasi rilis.

## Cara Menggunakan

Jika sub-agent belum terdaftar di sesi aktif, daftarkan dengan `define_subagent` menggunakan peran dan tanggung jawab di atas, lalu panggil dengan `invoke_subagent` sesuai fase kerja.
