<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('entitlements', function (Blueprint $table) {
            if (!Schema::hasColumn('entitlements', 'is_disciplinary')) {
                $table->boolean('is_disciplinary')->default(false)->after('type');
            }
            if (!Schema::hasColumn('entitlements', 'is_refunded')) {
                $table->boolean('is_refunded')->default(false)->after('is_disciplinary');
            }
            if (!Schema::hasColumn('entitlements', 'refunded_at')) {
                $table->timestamp('refunded_at')->nullable()->after('is_refunded');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('entitlements', function (Blueprint $table) {
            $table->dropColumn(['is_disciplinary', 'is_refunded', 'refunded_at']);
        });
    }
};
