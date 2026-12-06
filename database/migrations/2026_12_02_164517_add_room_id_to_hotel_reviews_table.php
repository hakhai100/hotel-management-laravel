<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hotel_reviews') && !Schema::hasColumn('hotel_reviews', 'room_id')) {
            Schema::table('hotel_reviews', function (Blueprint $table) {
                $table->unsignedBigInteger('room_id')->nullable()->after('user_id')->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('hotel_reviews') && Schema::hasColumn('hotel_reviews', 'room_id')) {
            Schema::table('hotel_reviews', function (Blueprint $table) {
                $table->dropColumn('room_id');
            });
        }
    }
};