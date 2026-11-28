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
            $table->timestamp('warning_notified_at')->nullable()->after('target_finish_at');
            $table->timestamp('overdue_notified_at')->nullable()->after('warning_notified_at');
        });

        Schema::table('notification_settings', function (Blueprint $table): void {
            $table->boolean('notify_on_task_overdue')->default(true)->after('notify_on_approval_decision');
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table): void {
            $table->dropColumn(['warning_notified_at', 'overdue_notified_at']);
        });

        Schema::table('notification_settings', function (Blueprint $table): void {
            $table->dropColumn('notify_on_task_overdue');
        });
    }
};
