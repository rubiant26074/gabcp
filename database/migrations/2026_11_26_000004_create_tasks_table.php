<?php

declare(strict_types=1);

use App\Enums\TaskStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tasks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('manpower_id')->constrained('manpowers')->cascadeOnDelete();
            $table->foreignId('fixed_schedule_id')->nullable()->constrained('fixed_schedules')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title', 150);
            $table->text('description')->nullable();
            $table->string('schedule_type', 20);
            $table->string('status', 20)->default(TaskStatus::Pending->value);
            $table->date('scheduled_date');
            $table->time('scheduled_start_time')->nullable();
            $table->unsignedSmallInteger('estimated_minutes');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('target_finish_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['fixed_schedule_id', 'scheduled_date']);
            $table->index(['scheduled_date', 'status']);
            $table->index(['manpower_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
};
