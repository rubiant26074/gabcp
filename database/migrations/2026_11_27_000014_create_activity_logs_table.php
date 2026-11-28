<?php

declare(strict_types=1);

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('user_name', 120)->nullable();
            $table->string('action', 60);
            $table->string('subject_type', 80)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('description', 255);
            $table->json('properties')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['action', 'created_at']);
            $table->index(['user_id', 'created_at']);
        });

        $permission = Permission::query()->firstOrCreate(
            ['slug' => 'activity_logs.view'],
            [
                'name' => 'Lihat Log Aktivitas',
                'group' => 'Administrasi',
                'description' => 'Melihat riwayat log aktivitas dan audit trail sistem.',
            ],
        );

        $adminRole = Role::query()->where('slug', 'admin')->first();

        if ($adminRole !== null) {
            $adminRole->permissions()->syncWithoutDetaching([$permission->id]);
        }
    }

    public function down(): void
    {
        Permission::query()->where('slug', 'activity_logs.view')->delete();

        Schema::dropIfExists('activity_logs');
    }
};
