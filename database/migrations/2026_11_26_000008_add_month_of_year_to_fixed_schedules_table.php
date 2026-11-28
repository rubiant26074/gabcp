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
            $table->unsignedTinyInteger('month_of_year')->nullable()->after('week_of_month');
        });
    }

    public function down(): void
    {
        Schema::table('fixed_schedules', function (Blueprint $table): void {
            $table->dropColumn('month_of_year');
        });
    }
};
