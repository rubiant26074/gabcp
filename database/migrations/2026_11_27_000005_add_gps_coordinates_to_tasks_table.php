<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table): void {
            $table->decimal('start_latitude', 10, 7)->nullable()->after('started_at');
            $table->decimal('start_longitude', 10, 7)->nullable()->after('start_latitude');
            $table->decimal('submit_latitude', 10, 7)->nullable()->after('submitted_at');
            $table->decimal('submit_longitude', 10, 7)->nullable()->after('submit_latitude');
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table): void {
            $table->dropColumn([
                'start_latitude',
                'start_longitude',
                'submit_latitude',
                'submit_longitude',
            ]);
        });
    }
};
