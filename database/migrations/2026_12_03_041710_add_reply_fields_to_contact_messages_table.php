<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('contact_messages')) {
            Schema::table('contact_messages', function (Blueprint $table) {
                if (!Schema::hasColumn('contact_messages', 'admin_reply')) {
                    $table->text('admin_reply')->nullable()->after('message');
                }
                if (!Schema::hasColumn('contact_messages', 'replied_by')) {
                    $table->string('replied_by', 150)->nullable()->after('admin_reply');
                }
                if (!Schema::hasColumn('contact_messages', 'replied_at')) {
                    $table->timestamp('replied_at')->nullable()->after('replied_by');
                }
                if (!Schema::hasColumn('contact_messages', 'customer_seen')) {
                    $table->boolean('customer_seen')->default(true)->after('status');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('contact_messages')) {
            Schema::table('contact_messages', function (Blueprint $table) {
                $table->dropColumn(['admin_reply', 'replied_by', 'replied_at', 'customer_seen']);
            });
        }
    }
};