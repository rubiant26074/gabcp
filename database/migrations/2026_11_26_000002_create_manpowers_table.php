<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('manpowers', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 100);
            $table->string('code', 30)->unique();
            $table->string('division', 60);
            $table->string('phone', 25)->nullable();
            $table->string('avatar_color', 7)->default('#3B82F6');
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['is_active', 'division']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('manpowers');
    }
};
