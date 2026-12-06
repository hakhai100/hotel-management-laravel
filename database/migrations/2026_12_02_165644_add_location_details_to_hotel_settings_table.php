<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hotel_settings') && !Schema::hasColumn('hotel_settings', 'location_details')) {
            Schema::table('hotel_settings', function (Blueprint $table) {
                $table->text('location_details')->nullable()->after('address');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('hotel_settings') && Schema::hasColumn('hotel_settings', 'location_details')) {
            Schema::table('hotel_settings', function (Blueprint $table) {
                $table->dropColumn('location_details');
            });
        }
    }
};