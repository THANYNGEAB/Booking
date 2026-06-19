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
        Schema::create('invoices', function (Blueprint $table) {
            $table->string('id', 20)->primary();
            $table->string('booking_id', 20)->unique();
            $table->foreign('booking_id')->references('id')->on('bookings')->cascadeOnDelete();
            $table->string('client_name');
            $table->string('room_name');
            $table->date('checkin_date');
            $table->date('checkout_date');
            $table->string('checkin_time', 5)->nullable();
            $table->string('checkout_time', 5)->nullable();
            $table->tinyInteger('nights');
            $table->decimal('price_per_night', 10, 2);
            $table->decimal('amount', 10, 2);
            $table->enum('status', ['paid', 'refunded', 'void'])->default('paid');
            $table->timestamp('issued_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
