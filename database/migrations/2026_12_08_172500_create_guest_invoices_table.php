<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('guest_invoices')) {
            Schema::create('guest_invoices', function (Blueprint $table) {
                $table->id();
                $table->string('guest_name');
                $table->unsignedBigInteger('table_id')->nullable();
                $table->unsignedBigInteger('chair_id')->nullable();
                $table->unsignedBigInteger('work_shift_id')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('guest_invoices');
    }
};
