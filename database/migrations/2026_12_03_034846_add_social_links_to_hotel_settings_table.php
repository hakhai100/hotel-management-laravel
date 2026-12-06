<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hotel_settings')) {
            Schema::table('hotel_settings', function (Blueprint $table) {
                if (!Schema::hasColumn('hotel_settings', 'telegram_url')) {
                    $table->string('telegram_url')->nullable()->after('phone');
                }
                if (!Schema::hasColumn('hotel_settings', 'facebook_url')) {
                    $table->string('facebook_url')->nullable()->after('telegram_url');
                }
                if (!Schema::hasColumn('hotel_settings', 'contact_email')) {
                    $table->string('contact_email')->nullable()->after('facebook_url');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('hotel_settings')) {
            Schema::table('hotel_settings', function (Blueprint $table) {
                $table->dropColumn(['telegram_url', 'facebook_url', 'contact_email']);
            });
        }
    }
};