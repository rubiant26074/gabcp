<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('locations', function (Blueprint $table): void {
            $table->string('qr_token', 64)->unique()->nullable()->after('name');
        });

        DB::table('locations')
            ->whereNull('qr_token')
            ->orderBy('id')
            ->chunkById(100, function ($locations): void {
                foreach ($locations as $location) {
                    DB::table('locations')
                        ->where('id', $location->id)
                        ->update(['qr_token' => Str::uuid()->toString()]);
                }
            });

        Schema::table('tasks', function (Blueprint $table): void {
            $table->boolean('start_qr_verified')->default(false)->after('start_longitude');
            $table->timestamp('start_qr_scanned_at')->nullable()->after('start_qr_verified');
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table): void {
            $table->dropColumn(['start_qr_verified', 'start_qr_scanned_at']);
        });

        Schema::table('locations', function (Blueprint $table): void {
            $table->dropUnique(['qr_token']);
            $table->dropColumn('qr_token');
        });
    }
};
