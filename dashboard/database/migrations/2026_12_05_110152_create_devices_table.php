<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('devices', function (Blueprint $table) {
            $table->id();
            $table->string('device_id', 50)->unique();
            $table->string('name', 100);
            $table->string('location_note', 255)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('fw_version', 20)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->enum('status', ['online', 'offline', 'unknown'])->default('unknown');
            $table->dateTime('last_seen_at')->nullable()->index();
            $table->unsignedBigInteger('last_reading_id')->nullable()->index();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('devices');
    }
};
