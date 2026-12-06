<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservation_reminder_deliveries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('reservation_id')->constrained()->cascadeOnDelete();
            $table->string('event', 100);
            $table->timestamp('sent_at');
            $table->timestamps();
            $table->unique(['reservation_id', 'event'], 'reservation_reminder_delivery_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservation_reminder_deliveries');
    }
};
