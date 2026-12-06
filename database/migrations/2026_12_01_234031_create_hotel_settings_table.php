<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('hotel_settings')) {
            Schema::create('hotel_settings', function (Blueprint $table) {
                $table->id();
                $table->string('hotel_name')->default('Grand Hotel');
                $table->string('phone', 50)->nullable();
                $table->string('address')->nullable();
                $table->string('currency_symbol', 10)->default('$');
                $table->string('check_in_time', 20)->default('14:00');
                $table->string('check_out_time', 20)->default('12:00');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('hotel_settings');
    }
};