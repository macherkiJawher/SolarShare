<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_id');
            $table->foreignId('renter_id');
            $table->date('start_date');
            $table->date('end_date');
            $table->decimal('daily_price', 10, 2);
            $table->decimal('total_price', 10, 2);
            $table->enum('status', ['PENDING', 'ACCEPTED', 'REJECTED', 'CANCELLED', 'COMPLETED'])->default('PENDING');
            $table->text('message')->nullable();
            $table->timestamps();

            $table->index('equipment_id');
            $table->index('renter_id');
            $table->index('status');
            $table->index('start_date');
            $table->index('end_date');
            $table->foreign('equipment_id')->references('id')->on('equipments')->restrictOnDelete();
            $table->foreign('renter_id')->references('id')->on('users')->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reservations');
    }
};
