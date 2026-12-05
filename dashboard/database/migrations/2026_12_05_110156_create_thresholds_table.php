<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('thresholds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_id')->nullable()->constrained('devices')->cascadeOnDelete();
            $table->string('parameter', 30);
            $table->decimal('warn_min', 8, 2)->nullable();
            $table->decimal('warn_max', 8, 2)->nullable();
            $table->decimal('crit_min', 8, 2)->nullable();
            $table->decimal('crit_max', 8, 2)->nullable();
            $table->decimal('hysteresis', 8, 2)->default(0);
            $table->unsignedInteger('min_duration_sec')->default(60);
            $table->boolean('is_enabled')->default(true);
            $table->timestamps();

            $table->unique(['device_id', 'parameter']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('thresholds');
    }
};
