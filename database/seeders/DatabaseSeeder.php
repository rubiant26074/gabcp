<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\ScheduleFrequency;
use App\Enums\TaskScheduleType;
use App\Enums\TaskStatus;
use App\Enums\UserRole;
use App\Models\FixedSchedule;
use App\Models\Location;
use App\Models\Manpower;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call(LocationSeeder::class);

        $deltamas = Location::query()->where('name', 'Pabrik Deltamas')->first();
        $deltaSilicon = Location::query()->where('name', 'Pabrik Delta Silicon')->first();
        $citarik = Location::query()->where('name', 'Pabrik Citarik')->first();
        $mbj = Location::query()->where('name', 'Gudang MBJ')->first();
        $ambrosia = Location::query()->where('name', 'Rumah Ambrosia Simpruk')->first();
        $admin = User::query()->updateOrCreate(
            ['email' => 'admin@ga.test'],
            [
                'name' => 'Admin General Affair',
                'password' => Hash::make('password'),
                'role' => UserRole::Admin,
                'email_verified_at' => now(),
            ]
        );

        $supervisor = User::query()->updateOrCreate(
            ['email' => 'supervisor@ga.test'],
            [
                'name' => 'Andi Wijaya (Supervisor GA)',
                'password' => Hash::make('password'),
                'role' => UserRole::Supervisor,
                'email_verified_at' => now(),
            ]
        );

        $staffBudi = User::query()->updateOrCreate(
            ['email' => 'staff@ga.test'],
            [
                'name' => 'Budi Santoso',
                'password' => Hash::make('password'),
                'role' => UserRole::Manpower,
                'email_verified_at' => now(),
            ]
        );

        $budi = Manpower::query()->updateOrCreate(
            ['code' => 'GA-001'],
            [
                'user_id' => $staffBudi->id,
                'name' => 'Budi Santoso',
                'division' => 'Teknisi Listrik',
                'phone' => '081234567801',
                'avatar_color' => '#3B82F6',
                'is_active' => true,
                'notes' => 'Spesialis panel listrik & genset gedung utama.',
            ]
        );

        $agus = Manpower::query()->updateOrCreate(
            ['code' => 'GA-002'],
            [
                'name' => 'Agus Setiawan',
                'division' => 'Teknisi AC',
                'phone' => '081234567802',
                'avatar_color' => '#0EA5E9',
                'is_active' => true,
                'notes' => 'Penanggung jawab HVAC lantai 1-5.',
            ]
        );

        $siti = Manpower::query()->updateOrCreate(
            ['code' => 'GA-003'],
            [
                'name' => 'Siti Rahmawati',
                'division' => 'Kebersihan',
                'phone' => '081234567803',
                'avatar_color' => '#10B981',
                'is_active' => true,
                'notes' => 'Koordinator kebersihan lobby & ruang meeting.',
            ]
        );

        $dedi = Manpower::query()->updateOrCreate(
            ['code' => 'GA-004'],
            [
                'name' => 'Dedi Kurniawan',
                'division' => 'Kurir & Logistik',
                'phone' => '081234567804',
                'avatar_color' => '#F59E0B',
                'is_active' => true,
                'notes' => 'Distribusi dokumen & penerimaan paket resepsionis.',
            ]
        );

        $hendra = Manpower::query()->updateOrCreate(
            ['code' => 'GA-005'],
            [
                'name' => 'Hendra Gunawan',
                'division' => 'Security & Maintenance',
                'phone' => '081234567805',
                'avatar_color' => '#8B5CF6',
                'is_active' => true,
                'notes' => 'Patroli CCTV, akses pintu, & pemeliharaan umum.',
            ]
        );

        $rina = Manpower::query()->updateOrCreate(
            ['code' => 'GA-006'],
            [
                'name' => 'Rina Marlina',
                'division' => 'Kebersihan',
                'phone' => '081234567806',
                'avatar_color' => '#EC4899',
                'is_active' => true,
                'notes' => 'Kebersihan pantry & area kerja lantai 2-3.',
            ]
        );

        $now = now();
        $today = $now->toDateString();

        // Jadwal Tetap (Harian, Mingguan, Bulanan)
        $fsPanel = FixedSchedule::query()->create([
            'manpower_id' => $budi->id,
            'location_id' => $deltamas?->id,
            'title' => 'Pengecekan Panel Listrik & Genset Pagi',
            'description' => 'Cek tegangan, suhu panel, dan level bahan bakar genset.',
            'frequency' => ScheduleFrequency::Daily,
            'start_time' => '07:30:00',
            'estimated_minutes' => 45,
            'is_active' => true,
        ]);

        $fsAc = FixedSchedule::query()->create([
            'manpower_id' => $agus->id,
            'location_id' => $deltaSilicon?->id,
            'title' => 'Inspeksi Suhu & Filter AC Ruang Server',
            'description' => 'Pastikan suhu ruang server stabil di 18-20°C.',
            'frequency' => ScheduleFrequency::Daily,
            'start_time' => '08:00:00',
            'estimated_minutes' => 30,
            'is_active' => true,
        ]);

        $fsLobby = FixedSchedule::query()->create([
            'manpower_id' => $siti->id,
            'location_id' => $citarik?->id,
            'title' => 'Pembersihan & Sterilisasi Ruang Meeting Utama',
            'description' => 'Bersihkan meja, kaca, dan isi ulang air mineral.',
            'frequency' => ScheduleFrequency::Daily,
            'start_time' => '08:30:00',
            'estimated_minutes' => 40,
            'is_active' => true,
        ]);

        $fsWeeklyCctv = FixedSchedule::query()->create([
            'manpower_id' => $hendra->id,
            'location_id' => $mbj?->id,
            'title' => 'Audit Rekaman & Kamera CCTV Mingguan',
            'description' => 'Periksa seluruh titik kamera gedung dan kapasitas NVR.',
            'frequency' => ScheduleFrequency::Weekly,
            'day_of_week' => $now->dayOfWeekIso,
            'start_time' => '09:00:00',
            'estimated_minutes' => 60,
            'is_active' => true,
        ]);

        FixedSchedule::query()->create([
            'manpower_id' => $dedi->id,
            'location_id' => $ambrosia?->id,
            'title' => 'Stock Opname ATK & Perlengkapan Kantor Bulanan',
            'description' => 'Hitung stok kertas, tinta printer, dan perlengkapan pantry.',
            'frequency' => ScheduleFrequency::Monthly,
            'day_of_month' => $now->day,
            'start_time' => '13:30:00',
            'estimated_minutes' => 90,
            'is_active' => true,
        ]);

        // 1. Tugas in_progress Normal (sisa waktu cukup banyak)
        Task::query()->create([
            'manpower_id' => $budi->id,
            'location_id' => $fsPanel->location_id,
            'fixed_schedule_id' => $fsPanel->id,
            'created_by' => $supervisor->id,
            'title' => $fsPanel->title,
            'description' => $fsPanel->description,
            'schedule_type' => TaskScheduleType::Fixed,
            'status' => TaskStatus::InProgress,
            'scheduled_date' => $today,
            'scheduled_start_time' => '07:30:00',
            'estimated_minutes' => 45,
            'started_at' => $now->copy()->subMinutes(10),
            'target_finish_at' => $now->copy()->addMinutes(35),
        ]);

        // 2. Tugas in_progress Mendekati Batas Waktu (Warning <= 5 menit)
        Task::query()->create([
            'manpower_id' => $agus->id,
            'location_id' => $fsAc->location_id,
            'fixed_schedule_id' => $fsAc->id,
            'created_by' => $supervisor->id,
            'title' => $fsAc->title,
            'description' => $fsAc->description,
            'schedule_type' => TaskScheduleType::Fixed,
            'status' => TaskStatus::InProgress,
            'scheduled_date' => $today,
            'scheduled_start_time' => '08:00:00',
            'estimated_minutes' => 30,
            'started_at' => $now->copy()->subMinutes(27),
            'target_finish_at' => $now->copy()->addMinutes(3),
        ]);

        // 3. Tugas in_progress OVERDUE (melewati batas waktu)
        Task::query()->create([
            'manpower_id' => $hendra->id,
            'location_id' => $fsWeeklyCctv->location_id,
            'fixed_schedule_id' => $fsWeeklyCctv->id,
            'created_by' => $admin->id,
            'title' => $fsWeeklyCctv->title,
            'description' => $fsWeeklyCctv->description,
            'schedule_type' => TaskScheduleType::Fixed,
            'status' => TaskStatus::InProgress,
            'scheduled_date' => $today,
            'scheduled_start_time' => '09:00:00',
            'estimated_minutes' => 60,
            'started_at' => $now->copy()->subMinutes(72),
            'target_finish_at' => $now->copy()->subMinutes(12),
        ]);

        // 4. Tugas Pending (antrean)
        Task::query()->create([
            'manpower_id' => $budi->id,
            'location_id' => $deltamas?->id,
            'created_by' => $supervisor->id,
            'title' => 'Penggantian Lampu LED Koridor Lantai 3',
            'description' => 'Ada 3 titik lampu berkedip di koridor sayap barat.',
            'schedule_type' => TaskScheduleType::Adhoc,
            'status' => TaskStatus::Pending,
            'scheduled_date' => $today,
            'scheduled_start_time' => '13:00:00',
            'estimated_minutes' => 30,
        ]);

        Task::query()->create([
            'manpower_id' => $siti->id,
            'location_id' => $fsLobby->location_id,
            'fixed_schedule_id' => $fsLobby->id,
            'created_by' => null,
            'title' => $fsLobby->title,
            'description' => $fsLobby->description,
            'schedule_type' => TaskScheduleType::Fixed,
            'status' => TaskStatus::Pending,
            'scheduled_date' => $today,
            'scheduled_start_time' => '08:30:00',
            'estimated_minutes' => 40,
        ]);

        Task::query()->create([
            'manpower_id' => $dedi->id,
            'location_id' => $ambrosia?->id,
            'created_by' => $supervisor->id,
            'title' => 'Antar Dokumen Kontrak ke Gedung Annex',
            'description' => 'Serahkan langsung ke bagian Legal lantai 4.',
            'schedule_type' => TaskScheduleType::Adhoc,
            'status' => TaskStatus::Pending,
            'scheduled_date' => $today,
            'scheduled_start_time' => '11:00:00',
            'estimated_minutes' => 25,
        ]);

        // 5. Tugas Completed hari ini
        Task::query()->create([
            'manpower_id' => $rina->id,
            'location_id' => $citarik?->id,
            'created_by' => $supervisor->id,
            'title' => 'Pembersihan Pantry & Mesin Kopi Lantai 2',
            'description' => 'Pembersihan rutin pagi sebelum jam operasional.',
            'schedule_type' => TaskScheduleType::Adhoc,
            'status' => TaskStatus::Completed,
            'scheduled_date' => $today,
            'scheduled_start_time' => '07:00:00',
            'estimated_minutes' => 30,
            'started_at' => $now->copy()->subHours(2),
            'target_finish_at' => $now->copy()->subHours(2)->addMinutes(30),
            'completed_at' => $now->copy()->subHours(2)->addMinutes(25),
            'notes' => 'Selesai tepat waktu, stok kopi dan gula sudah diisi ulang.',
        ]);

        Task::query()->create([
            'manpower_id' => $dedi->id,
            'location_id' => $mbj?->id,
            'created_by' => $admin->id,
            'title' => 'Distribusi Paket Ekspedisi Pagi',
            'description' => 'Pengiriman paket masuk ke divisi Finance dan HRD.',
            'schedule_type' => TaskScheduleType::Adhoc,
            'status' => TaskStatus::Completed,
            'scheduled_date' => $today,
            'scheduled_start_time' => '08:15:00',
            'estimated_minutes' => 20,
            'started_at' => $now->copy()->subMinutes(90),
            'target_finish_at' => $now->copy()->subMinutes(70),
            'completed_at' => $now->copy()->subMinutes(72),
            'notes' => 'Semua paket diterima PIC masing-masing.',
        ]);
    }
}
