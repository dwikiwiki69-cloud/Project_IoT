<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alarms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_id')->constrained('devices')->cascadeOnDelete();
            $table->string('parameter', 30);
            $table->string('level', 10);
            $table->decimal('trigger_value', 10, 2)->nullable();
            $table->decimal('peak_value', 10, 2)->nullable();
            $table->string('message', 255);
            $table->dateTime('started_at');
            $table->dateTime('ended_at')->nullable();
            $table->foreignId('acknowledged_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('acknowledged_at')->nullable();
            $table->text('ack_note')->nullable();
            $table->dateTime('last_notified_at')->nullable();
            $table->timestamps();

            $table->index(['device_id', 'parameter', 'ended_at']);
            $table->index('started_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alarms');
    }
};
