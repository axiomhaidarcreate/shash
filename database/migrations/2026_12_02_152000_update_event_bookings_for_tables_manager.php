<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('event_bookings', function (Blueprint $table) {
            $table->unsignedBigInteger('event_id')->nullable()->change();
            if (!Schema::hasColumn('event_bookings', 'booking_date')) {
                $table->date('booking_date')->nullable()->after('event_id');
            }
            if (!Schema::hasColumn('event_bookings', 'transferred_to_reception')) {
                $table->boolean('transferred_to_reception')->default(false)->after('status');
            }
            if (!Schema::hasColumn('event_bookings', 'transferred_at')) {
                $table->timestamp('transferred_at')->nullable()->after('transferred_to_reception');
            }
            if (!Schema::hasColumn('event_bookings', 'created_by')) {
                $table->unsignedBigInteger('created_by')->nullable()->after('transferred_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('event_bookings', function (Blueprint $table) {
            $table->dropColumn(['booking_date', 'transferred_to_reception', 'transferred_at', 'created_by']);
        });
    }
};
