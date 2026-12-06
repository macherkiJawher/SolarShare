<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservation_id')->unique();
            $table->foreignId('equipment_id');
            $table->foreignId('reviewer_id');
            $table->unsignedTinyInteger('rating');
            $table->text('comment')->nullable();
            $table->enum('status', ['PENDING', 'PUBLISHED', 'HIDDEN'])->default('PENDING');
            $table->text('moderation_note')->nullable();
            $table->timestamps();

            $table->index(['equipment_id', 'status', 'created_at']);
            $table->index(['status', 'created_at']);
            $table->index('reviewer_id');

            $table->foreign('reservation_id')->references('id')->on('reservations')->restrictOnDelete();
            $table->foreign('equipment_id')->references('id')->on('equipments')->restrictOnDelete();
            $table->foreign('reviewer_id')->references('id')->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
