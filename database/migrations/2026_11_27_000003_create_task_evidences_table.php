<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('task_evidences', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('task_id')->constrained('tasks')->cascadeOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type', 16);
            $table->string('file_path', 500);
            $table->text('description')->nullable();
            $table->timestamps();

            $table->index(['task_id', 'type'], 'task_evidences_task_id_type_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_evidences');
    }
};
