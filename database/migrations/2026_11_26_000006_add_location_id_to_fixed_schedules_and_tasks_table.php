<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fixed_schedules', function (Blueprint $table): void {
            $table->foreignId('location_id')
                ->nullable()
                ->after('manpower_id')
                ->constrained('locations')
                ->nullOnDelete();
        });

        Schema::table('tasks', function (Blueprint $table): void {
            $table->foreignId('location_id')
                ->nullable()
                ->after('manpower_id')
                ->constrained('locations')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('location_id');
        });

        Schema::table('fixed_schedules', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('location_id');
        });
    }
};
