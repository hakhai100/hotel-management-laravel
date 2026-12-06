<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('payment_code')->unique(); // ឧទាហរណ៍ PAY-0001
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete(); // អ្នកបង់ ឬអ្នកទទួល
            $table->decimal('amount', 10, 2);
            $table->string('payment_method')->default('Cash'); // Cash, Bank Transfer, Card, QR
            $table->string('status')->default('PAID'); // PAID, REFUNDED
            $table->string('note')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};