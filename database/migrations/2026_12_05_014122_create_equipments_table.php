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
        Schema::create('equipments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id');
            $table->string('name');
            $table->text('description');
            $table->string('category');
            $table->string('brand')->nullable();
            $table->unsignedInteger('power_watt')->nullable();
            $table->decimal('daily_price', 10, 2);
            $table->string('location');
            $table->string('image')->nullable();
            $table->enum('status', ['DRAFT', 'PENDING', 'AVAILABLE', 'UNAVAILABLE', 'SUSPENDED'])->default('DRAFT');
            $table->timestamps();
            $table->softDeletes();

            $table->index('owner_id');
            $table->index('status');
            $table->foreign('owner_id')->references('id')->on('users')->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('equipments');
    }
};
