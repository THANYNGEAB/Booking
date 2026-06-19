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
        Schema::create('notifications', function (Blueprint $table) {
            $table->string('id', 30)->primary();
            $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('booking_id', 20);
            $table->foreign('booking_id')->references('id')->on('bookings')->cascadeOnDelete();
            $table->enum('type', ['new_booking', 'payment_received', 'booking_cancelled', 'booking_confirmed'])->default('new_booking');
            $table->string('message', 500);
            $table->boolean('is_read')->default(false);
            $table->timestamp('read_at')->nullable();
            $table->timestamp('created_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
