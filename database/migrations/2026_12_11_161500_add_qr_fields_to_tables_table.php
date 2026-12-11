<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tables', function (Blueprint $table) {
            if (!Schema::hasColumn('tables', 'qr_token')) {
                $table->string('qr_token', 64)->nullable()->unique()->after('sort_order');
            }
            if (!Schema::hasColumn('tables', 'qr_enabled')) {
                $table->boolean('qr_enabled')->default(true)->after('qr_token');
            }
        });

        // Generate initial tokens for existing tables
        $tables = DB::table('tables')->whereNull('qr_token')->get();
        foreach ($tables as $t) {
            DB::table('tables')->where('id', $t->id)->update([
                'qr_token' => 'T' . $t->id . '-' . Str::random(12),
                'qr_enabled' => true,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('tables', function (Blueprint $table) {
            if (Schema::hasColumn('tables', 'qr_enabled')) {
                $table->dropColumn('qr_enabled');
            }
            if (Schema::hasColumn('tables', 'qr_token')) {
                $table->dropColumn('qr_token');
            }
        });
    }
};
