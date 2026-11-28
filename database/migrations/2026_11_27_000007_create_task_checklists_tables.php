<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fixed_schedule_checklists', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('fixed_schedule_id')->constrained('fixed_schedules')->cascadeOnDelete();
            $table->string('label', 200);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['fixed_schedule_id', 'sort_order'], 'fixed_schedule_checklists_schedule_sort_index');
        });

        Schema::create('task_checklists', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('task_id')->constrained('tasks')->cascadeOnDelete();
            $table->string('label', 200);
            $table->boolean('is_checked')->default(false);
            $table->timestamp('checked_at')->nullable();
            $table->foreignId('checked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['task_id', 'sort_order'], 'task_checklists_task_sort_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_checklists');
        Schema::dropIfExists('fixed_schedule_checklists');
    }
};
