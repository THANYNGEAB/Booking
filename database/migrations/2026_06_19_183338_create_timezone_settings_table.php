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
        Schema::create('timezone_settings', function (Blueprint $table) {
            $table->id();
            $table->string('timezone')->default('Asia/Phnom_Penh');
            $table->string('checkin_time')->default('10:00');
            $table->string('checkout_time')->default('10:00');
            $table->string('date_format')->default('Y-m-d');
            $table->boolean('use_local_time')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('timezone_settings');
    }
};
