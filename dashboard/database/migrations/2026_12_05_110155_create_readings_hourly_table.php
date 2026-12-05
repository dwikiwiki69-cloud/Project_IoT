<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('readings_hourly', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_id')->constrained('devices')->cascadeOnDelete();
            $table->dateTime('hour_start');
            $table->decimal('temperature_avg', 5, 2)->nullable();
            $table->decimal('temperature_min', 5, 2)->nullable();
            $table->decimal('temperature_max', 5, 2)->nullable();
            $table->decimal('humidity_avg', 5, 2)->nullable();
            $table->decimal('humidity_min', 5, 2)->nullable();
            $table->decimal('humidity_max', 5, 2)->nullable();
            $table->decimal('pm2_5_avg', 6, 1)->nullable();
            $table->decimal('pm2_5_min', 6, 1)->nullable();
            $table->decimal('pm2_5_max', 6, 1)->nullable();
            $table->decimal('pm10_avg', 6, 1)->nullable();
            $table->decimal('pm10_min', 6, 1)->nullable();
            $table->decimal('pm10_max', 6, 1)->nullable();
            $table->decimal('gas_ppm_avg', 8, 1)->nullable();
            $table->decimal('gas_ppm_min', 8, 1)->nullable();
            $table->decimal('gas_ppm_max', 8, 1)->nullable();
            $table->unsignedInteger('samples_count')->default(0);

            $table->unique(['device_id', 'hour_start']);
            $table->index('hour_start');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('readings_hourly');
    }
};
