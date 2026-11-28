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
        Schema::create('service_tickets', function (Blueprint $table): void {
            $table->id();
            $table->string('ticket_code', 30)->unique();
            $table->foreignId('requester_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('requester_name', 120);
            $table->string('requester_department', 100)->nullable();
            $table->foreignId('location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->foreignId('asset_id')->nullable()->constrained('assets')->nullOnDelete();
            $table->string('title', 150);
            $table->text('description');
            $table->string('priority', 20)->default('normal');
            $table->string('status', 20)->default('open');
            $table->foreignId('task_id')->nullable()->constrained('tasks')->nullOnDelete();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('resolution_notes')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'priority']);
        });

        $createTicketPerm = Permission::query()->firstOrCreate(
            ['slug' => 'tickets.create'],
            [
                'name' => 'Buat & Lihat Tiket Saya',
                'group' => 'Tiket & Helpdesk',
                'description' => 'Membuat tiket layanan internal GA dan melihat daftar tiket yang diajukan sendiri.',
            ]
        );

        $manageTicketPerm = Permission::query()->firstOrCreate(
            ['slug' => 'tickets.manage'],
            [
                'name' => 'Kelola & Konversi Tiket GA',
                'group' => 'Tiket & Helpdesk',
                'description' => 'Melihat seluruh tiket helpdesk, mengonversi tiket menjadi tugas ad-hoc, atau menolak tiket.',
            ]
        );

        $roles = Role::query()->whereIn('slug', ['admin', 'supervisor', 'manpower'])->get()->keyBy('slug');

        foreach (['admin', 'supervisor', 'manpower'] as $slug) {
            if ($roles->has($slug)) {
                $roles->get($slug)->permissions()->syncWithoutDetaching([$createTicketPerm->id]);
            }
        }

        foreach (['admin', 'supervisor'] as $slug) {
            if ($roles->has($slug)) {
                $roles->get($slug)->permissions()->syncWithoutDetaching([$manageTicketPerm->id]);
            }
        }
    }

    public function down(): void
    {
        Permission::query()->whereIn('slug', ['tickets.create', 'tickets.manage'])->delete();
        Schema::dropIfExists('service_tickets');
    }
};
