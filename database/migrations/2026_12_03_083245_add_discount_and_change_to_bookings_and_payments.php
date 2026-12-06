<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('bookings') && !Schema::hasColumn('bookings', 'discount_amount')) {
            Schema::table('bookings', function (Blueprint $table) {
                $table->decimal('discount_amount', 10, 2)->default(0)->after('total_amount');
            });
        }

        if (Schema::hasTable('payments')) {
            Schema::table('payments', function (Blueprint $table) {
                if (!Schema::hasColumn('payments', 'discount_amount')) {
                    $table->decimal('discount_amount', 10, 2)->default(0)->after('amount');
                }
                if (!Schema::hasColumn('payments', 'received_amount')) {
                    $table->decimal('received_amount', 10, 2)->nullable()->after('discount_amount');
                }
                if (!Schema::hasColumn('payments', 'change_amount')) {
                    $table->decimal('change_amount', 10, 2)->default(0)->after('received_amount');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('bookings') && Schema::hasColumn('bookings', 'discount_amount')) {
            Schema::table('bookings', function (Blueprint $table) {
                $table->dropColumn('discount_amount');
            });
        }

        if (Schema::hasTable('payments')) {
            Schema::table('payments', function (Blueprint $table) {
                $table->dropColumn(['discount_amount', 'received_amount', 'change_amount']);
            });
        }
    }
};