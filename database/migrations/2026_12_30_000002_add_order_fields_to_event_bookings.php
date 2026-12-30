<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('event_bookings', function (Blueprint $table) {
            if (!Schema::hasColumn('event_bookings', 'order_text')) {
                $table->text('order_text')->nullable()->after('admin_notes');
            }
            if (!Schema::hasColumn('event_bookings', 'arrival_time')) {
                $table->string('arrival_time')->nullable()->after('order_text');
            }
            if (!Schema::hasColumn('event_bookings', 'order_status')) {
                $table->string('order_status')->default('none')->after('arrival_time'); // none | pending | approved | rejected
            }
            if (!Schema::hasColumn('event_bookings', 'rejection_reason')) {
                $table->text('rejection_reason')->nullable()->after('order_status');
            }
        });
    }

    public function down(): void
    {
        Schema::table('event_bookings', function (Blueprint $table) {
            $table->dropColumn(['order_text', 'arrival_time', 'order_status', 'rejection_reason']);
        });
    }
};
