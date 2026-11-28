<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('manpower_leaves', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('manpower_id')->constrained('manpowers')->cascadeOnDelete();
            $table->date('leave_date');
            $table->string('type', 20);
            $table->string('notes', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['manpower_id', 'leave_date']);
            $table->index(['leave_date', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('manpower_leaves');
    }
};
