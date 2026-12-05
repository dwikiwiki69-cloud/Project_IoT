<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('alarm_id')->nullable()->constrained('alarms')->nullOnDelete();
            $table->string('channel', 20);
            $table->string('recipient', 100);
            $table->string('status', 10);
            $table->text('error')->nullable();
            $table->dateTime('sent_at');

            $table->index('alarm_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_logs');
    }
};
