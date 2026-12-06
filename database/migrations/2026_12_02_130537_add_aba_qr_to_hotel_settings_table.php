<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hotel_settings', function (Blueprint $table) {
            if (!Schema::hasColumn('hotel_settings', 'aba_qr_path')) {
                $table->string('aba_qr_path')->nullable()->after('currency_symbol');
            }
            if (!Schema::hasColumn('hotel_settings', 'aba_account_name')) {
                $table->string('aba_account_name', 120)->nullable()->after('aba_qr_path');
            }
            if (!Schema::hasColumn('hotel_settings', 'aba_account_number')) {
                $table->string('aba_account_number', 60)->nullable()->after('aba_account_name');
            }
        });
    }

    public function down(): void
    {
        Schema::table('hotel_settings', function (Blueprint $table) {
            foreach (['aba_qr_path', 'aba_account_name', 'aba_account_number'] as $col) {
                if (Schema::hasColumn('hotel_settings', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};