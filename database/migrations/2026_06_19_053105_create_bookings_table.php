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
        Schema::create('bookings', function (Blueprint $table) {
            $table->string('id', 20)->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_id')->constrained()->cascadeOnDelete();
            $table->string('guest_name');
            $table->string('guest_email');
            $table->string('guest_phone')->nullable();
            $table->tinyInteger('guests_count')->default(1);
            $table->string('room_name');
            $table->string('room_icon', 10)->default('🛏️');
            $table->date('checkin_date');
            $table->date('checkout_date');
            $table->tinyInteger('nights');
            $table->decimal('price_per_night', 10, 2);
            $table->decimal('amount', 10, 2);
            $table->enum('status', ['pending', 'paid', 'confirmed', 'cancelled'])->default('pending');
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->string('admin_note')->nullable();
            $table->string('cancel_request_reason')->nullable();
            $table->enum('cancel_request_status', ['pending', 'approved', 'refused'])->nullable();
            $table->string('cancel_refuse_reason')->nullable();
            $table->decimal('refund_amount', 10, 2)->nullable();
            $table->enum('refund_status', ['pending', 'sent'])->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
