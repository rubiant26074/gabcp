<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 80)->unique();
            $table->string('slug', 50)->unique();
            $table->string('badge_color', 30)->default('slate');
            $table->string('description', 255)->nullable();
            $table->boolean('is_system')->default(false);
            $table->timestamps();
        });

        Schema::create('permissions', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 80)->unique();
            $table->string('group', 50);
            $table->string('description', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('role_permission', function (Blueprint $table): void {
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $table->foreignId('permission_id')->constrained('permissions')->cascadeOnDelete();
            $table->primary(['role_id', 'permission_id']);
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('role_id')
                ->nullable()
                ->after('role')
                ->constrained('roles')
                ->nullOnDelete();
        });

        $this->seedRbacDefaults();
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('role_id');
        });

        Schema::dropIfExists('role_permission');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
    }

    private function seedRbacDefaults(): void
    {
        $now = now();

        $rolesData = [
            [
                'name' => 'Administrator',
                'slug' => 'admin',
                'badge_color' => 'purple',
                'description' => 'Akses penuh ke seluruh modul operasional, user, role, dan pengaturan sistem.',
                'is_system' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Supervisor GA',
                'slug' => 'supervisor',
                'badge_color' => 'blue',
                'description' => 'Mengelola operasional harian, jadwal, tugas, approval, aset, dan laporan KPI.',
                'is_system' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Manpower / Staff',
                'slug' => 'manpower',
                'badge_color' => 'teal',
                'description' => 'Mengakses portal Tugas Saya dan mengerjakan tugas lapangan yang ditugaskan.',
                'is_system' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ];

        DB::table('roles')->insert($rolesData);

        $permissionsData = [
            ['name' => 'Lihat Dashboard Monitoring', 'slug' => 'dashboard.view', 'group' => 'Dashboard', 'description' => 'Mengakses halaman dashboard dan ringkasan monitoring harian.'],
            ['name' => 'Lihat Daftar Tugas', 'slug' => 'tasks.view', 'group' => 'Tugas', 'description' => 'Melihat daftar tugas, detail tugas, dan ekspor PDF tugas.'],
            ['name' => 'Buat & Tugaskan Tugas', 'slug' => 'tasks.create', 'group' => 'Tugas', 'description' => 'Membuat tugas ad-hoc dan menjadwalkan tugas baru.'],
            ['name' => 'Kelola Eksekusi Tugas', 'slug' => 'tasks.execute', 'group' => 'Tugas', 'description' => 'Mengubah status, memulai, menyelesaikan, atau membatalkan tugas.'],
            ['name' => 'Hapus Tugas', 'slug' => 'tasks.delete', 'group' => 'Tugas', 'description' => 'Menghapus tugas dari sistem atau matriks jadwal.'],
            ['name' => 'Akses Portal Tugas Saya', 'slug' => 'my_tasks.access', 'group' => 'Portal Manpower', 'description' => 'Mengakses portal Tugas Saya untuk mengerjakan tugas lapangan.'],
            ['name' => 'Lihat Antrean Approval', 'slug' => 'approvals.view', 'group' => 'Approval', 'description' => 'Melihat daftar tugas yang menunggu persetujuan supervisor.'],
            ['name' => 'Putuskan Approval Tugas', 'slug' => 'approvals.decide', 'group' => 'Approval', 'description' => 'Menyetujui atau menolak hasil pengerjaan tugas manpower.'],
            ['name' => 'Kelola Data Manpower', 'slug' => 'manpowers.manage', 'group' => 'Master Data', 'description' => 'Mengelola data manpower serta status cuti/libur manpower.'],
            ['name' => 'Kelola Jadwal Tetap', 'slug' => 'schedules.manage', 'group' => 'Jadwal', 'description' => 'Mengelola jadwal tetap, matriks bulanan, dan generate tugas harian.'],
            ['name' => 'Kelola Lokasi', 'slug' => 'locations.manage', 'group' => 'Master Data', 'description' => 'Menambah, mengubah, dan menghapus master data lokasi.'],
            ['name' => 'Lihat Data Aset', 'slug' => 'assets.view', 'group' => 'Aset', 'description' => 'Melihat detail aset dan halaman QR aset.'],
            ['name' => 'Kelola Data Aset', 'slug' => 'assets.manage', 'group' => 'Aset', 'description' => 'Menambah, mengubah, dan menghapus master data aset.'],
            ['name' => 'Lihat Laporan & Ekspor', 'slug' => 'reports.view', 'group' => 'Laporan', 'description' => 'Mengakses laporan KPI serta ekspor CSV dan PDF.'],
            ['name' => 'Kelola Pengguna', 'slug' => 'users.manage', 'group' => 'Administrasi', 'description' => 'Menambah, mengubah, dan menghapus akun pengguna.'],
            ['name' => 'Kelola Role & Hak Akses', 'slug' => 'roles.manage', 'group' => 'Administrasi', 'description' => 'Mengelola role kustom dan pemetaan permission RBAC.'],
            ['name' => 'Kelola Pengaturan Sistem', 'slug' => 'settings.manage', 'group' => 'Administrasi', 'description' => 'Mengelola pengaturan notifikasi eksternal dan reset database.'],
        ];

        $permissionsToInsert = array_map(static fn (array $item): array => [
            ...$item,
            'created_at' => $now,
            'updated_at' => $now,
        ], $permissionsData);

        DB::table('permissions')->insert($permissionsToInsert);

        $roleIdsBySlug = DB::table('roles')->pluck('id', 'slug');
        $permissionIdsBySlug = DB::table('permissions')->pluck('id', 'slug');

        $rolePermissionMap = [
            'admin' => $permissionIdsBySlug->keys()->all(),
            'supervisor' => [
                'dashboard.view',
                'tasks.view',
                'tasks.create',
                'tasks.execute',
                'tasks.delete',
                'approvals.view',
                'approvals.decide',
                'manpowers.manage',
                'schedules.manage',
                'locations.manage',
                'assets.view',
                'assets.manage',
                'reports.view',
            ],
            'manpower' => [
                'my_tasks.access',
                'assets.view',
            ],
        ];

        $pivotRows = [];
        foreach ($rolePermissionMap as $roleSlug => $permissionSlugs) {
            $roleId = $roleIdsBySlug->get($roleSlug);
            if ($roleId === null) {
                continue;
            }

            foreach ($permissionSlugs as $permissionSlug) {
                $permissionId = $permissionIdsBySlug->get($permissionSlug);
                if ($permissionId === null) {
                    continue;
                }

                $pivotRows[] = [
                    'role_id' => $roleId,
                    'permission_id' => $permissionId,
                ];
            }
        }

        if ($pivotRows !== []) {
            DB::table('role_permission')->insert($pivotRows);
        }

        foreach ($roleIdsBySlug as $roleSlug => $roleId) {
            DB::table('users')
                ->where('role', $roleSlug)
                ->whereNull('role_id')
                ->update(['role_id' => $roleId]);
        }
    }
};
