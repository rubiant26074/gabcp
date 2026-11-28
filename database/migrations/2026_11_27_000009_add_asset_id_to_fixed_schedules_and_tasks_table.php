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
            $table->foreignId('asset_id')
                ->nullable()
                ->after('location_id')
                ->constrained('assets')
                ->nullOnDelete();
        });

        Schema::table('tasks', function (Blueprint $table): void {
            $table->foreignId('asset_id')
                ->nullable()
                ->after('location_id')
                ->constrained('assets')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('asset_id');
        });

        Schema::table('fixed_schedules', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('asset_id');
        });
    }
};
