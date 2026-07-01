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
        Schema::create('room_dates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')
                ->constrained()->onDelete('cascade');
            $table->string('booking_id', 20)->nullable();
            $table->foreign('booking_id')->references('id')->on('bookings')->onDelete('cascade');
            $table->date('date');
            $table->enum('status', [
                'free',
                'sold_out',
                'maintenance',
            ])->default('free');
            $table->timestamps();

            $table->unique(['room_id', 'date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('room_dates');
    }
};
