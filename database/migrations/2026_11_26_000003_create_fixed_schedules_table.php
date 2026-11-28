<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fixed_schedules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('manpower_id')->constrained('manpowers')->cascadeOnDelete();
            $table->string('title', 150);
            $table->text('description')->nullable();
            $table->string('frequency', 20);
            $table->unsignedTinyInteger('day_of_week')->nullable();
            $table->unsignedTinyInteger('day_of_month')->nullable();
            $table->time('start_time');
            $table->unsignedSmallInteger('estimated_minutes');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['is_active', 'frequency']);
            $table->index(['manpower_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fixed_schedules');
    }
};
