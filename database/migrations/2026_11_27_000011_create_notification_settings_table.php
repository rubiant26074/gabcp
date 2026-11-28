<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_settings', function (Blueprint $table): void {
            $table->id();
            $table->boolean('telegram_enabled')->default(false);
            $table->text('telegram_bot_token')->nullable();
            $table->string('telegram_chat_id', 100)->nullable();
            $table->boolean('whatsapp_enabled')->default(false);
            $table->string('whatsapp_webhook_url', 500)->nullable();
            $table->text('whatsapp_api_token')->nullable();
            $table->string('whatsapp_default_target', 100)->nullable();
            $table->boolean('notify_on_task_assigned')->default(true);
            $table->boolean('notify_on_waiting_approval')->default(true);
            $table->boolean('notify_on_approval_decision')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_settings');
    }
};
