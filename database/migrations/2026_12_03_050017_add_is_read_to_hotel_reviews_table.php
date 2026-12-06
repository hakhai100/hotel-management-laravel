<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hotel_reviews') && !Schema::hasColumn('hotel_reviews', 'is_read')) {
            Schema::table('hotel_reviews', function (Blueprint $table) {
                $table->boolean('is_read')->default(false)->after('comment');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('hotel_reviews') && Schema::hasColumn('hotel_reviews', 'is_read')) {
            Schema::table('hotel_reviews', function (Blueprint $table) {
                $table->dropColumn('is_read');
            });
        }
    }
};