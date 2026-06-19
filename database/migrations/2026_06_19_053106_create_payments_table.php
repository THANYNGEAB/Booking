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
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('booking_id', 20);
            $table->foreign('booking_id')->references('id')->on('bookings')->cascadeOnDelete();
            $table->decimal('amount', 10, 2);
            $table->string('method', 50)->default('KHQR-Demo');
            $table->string('reference_no')->nullable();
            $table->text('qr_data')->nullable();
            $table->enum('status', ['pending', 'success', 'failed'])->default('success');
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
