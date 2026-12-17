<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('table_calls')) {
            Schema::create('table_calls', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('table_id')->index();
                $table->unsignedBigInteger('chair_id')->nullable();
                $table->string('table_number');
                $table->string('chair_number')->nullable();
                $table->string('guest_name')->nullable();
                $table->text('message');
                $table->string('status')->default('pending')->index();
                $table->unsignedBigInteger('handled_by')->nullable();
                $table->timestamp('handled_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('table_calls');
    }
};
