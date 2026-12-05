<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sensor_readings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_id')->constrained('devices')->cascadeOnDelete();
            $table->decimal('temperature', 5, 2)->nullable();
            $table->decimal('humidity', 5, 2)->nullable();
            $table->decimal('pm1_0', 6, 1)->nullable();
            $table->decimal('pm2_5', 6, 1)->nullable();
            $table->decimal('pm10', 6, 1)->nullable();
            $table->unsignedInteger('gas_ppm')->nullable();
            $table->unsignedSmallInteger('gas_raw')->nullable();
            $table->boolean('gas_warming_up')->default(false);
            $table->smallInteger('rssi')->nullable();
            $table->unsignedInteger('uptime')->nullable();
            $table->unsignedInteger('seq')->nullable();
            $table->dateTime('recorded_at');
            $table->dateTime('received_at');

            $table->index(['device_id', 'recorded_at']);
            $table->index('recorded_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sensor_readings');
    }
};
