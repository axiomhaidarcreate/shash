<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'guest_settled_at')) {
                $table->timestamp('guest_settled_at')->nullable()->after('guest_reminder_note');
            }
        });

        Schema::table('guest_invoices', function (Blueprint $table) {
            if (!Schema::hasColumn('guest_invoices', 'guest_settled_at')) {
                $table->timestamp('guest_settled_at')->nullable()->after('created_by');
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (Schema::hasColumn('orders', 'guest_settled_at')) {
                $table->dropColumn('guest_settled_at');
            }
        });
        Schema::table('guest_invoices', function (Blueprint $table) {
            if (Schema::hasColumn('guest_invoices', 'guest_settled_at')) {
                $table->dropColumn('guest_settled_at');
            }
        });
    }
};
