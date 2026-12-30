<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (!Schema::hasColumn('products', 'warranty_months')) {
                $table->integer('warranty_months')->nullable()->after('tax_percentage');
            }
            if (!Schema::hasColumn('products', 'cost_price')) {
                $table->decimal('cost_price', 12, 4)->default(0)->after('price');
            }
        });

        Schema::table('suppliers', function (Blueprint $table) {
            if (!Schema::hasColumn('suppliers', 'extra_phone')) {
                $table->string('extra_phone')->nullable()->after('phone');
            }
            if (!Schema::hasColumn('suppliers', 'commercial_register')) {
                $table->string('commercial_register')->nullable()->after('tax_number');
            }
            if (!Schema::hasColumn('suppliers', 'notes')) {
                $table->text('notes')->nullable()->after('website');
            }
        });

        Schema::table('purchase_invoices', function (Blueprint $table) {
            if (!Schema::hasColumn('purchase_invoices', 'supplier_invoice_number')) {
                $table->string('supplier_invoice_number')->nullable()->after('invoice_number');
            }
            if (!Schema::hasColumn('purchase_invoices', 'purchase_date')) {
                $table->date('purchase_date')->nullable()->after('supplier_invoice_number');
            }
        });

        Schema::table('purchase_invoice_items', function (Blueprint $table) {
            if (!Schema::hasColumn('purchase_invoice_items', 'tax_percentage')) {
                $table->decimal('tax_percentage', 5, 2)->default(15)->after('unit_price');
            }
            if (!Schema::hasColumn('purchase_invoice_items', 'tax_amount')) {
                $table->decimal('tax_amount', 12, 2)->default(0)->after('tax_percentage');
            }
        });

        if (!Schema::hasTable('warehouses')) {
            Schema::create('warehouses', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('address')->nullable();
                $table->string('phone')->nullable();
                $table->boolean('is_default')->default(false);
                $table->timestamps();
            });

            DB::table('warehouses')->insert([
                'name' => 'المخزن الرئيسي',
                'address' => 'المقر الرئيسي',
                'phone' => null,
                'is_default' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        if (!Schema::hasTable('warehouse_stocks')) {
            Schema::create('warehouse_stocks', function (Blueprint $table) {
                $table->id();
                $table->foreignId('warehouse_id')->constrained('warehouses')->cascadeOnDelete();
                $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
                $table->decimal('quantity', 12, 2)->default(0);
                $table->timestamps();
                $table->unique(['warehouse_id', 'product_id']);
            });
        }

        if (!Schema::hasTable('warehouse_transfers')) {
            Schema::create('warehouse_transfers', function (Blueprint $table) {
                $table->id();
                $table->string('transfer_number');
                $table->foreignId('from_warehouse_id')->constrained('warehouses')->cascadeOnDelete();
                $table->foreignId('to_warehouse_id')->constrained('warehouses')->cascadeOnDelete();
                $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
                $table->decimal('quantity', 12, 2);
                $table->text('notes')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('warehouse_stocktakes')) {
            Schema::create('warehouse_stocktakes', function (Blueprint $table) {
                $table->id();
                $table->string('stocktake_number');
                $table->foreignId('warehouse_id')->constrained('warehouses')->cascadeOnDelete();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('warehouse_stocktake_items')) {
            Schema::create('warehouse_stocktake_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('warehouse_stocktake_id')->constrained('warehouse_stocktakes')->cascadeOnDelete();
                $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
                $table->decimal('system_quantity', 12, 2)->default(0);
                $table->decimal('actual_quantity', 12, 2)->default(0);
                $table->decimal('difference', 12, 2)->default(0);
                $table->string('reason')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('warehouse_stocktake_items');
        Schema::dropIfExists('warehouse_stocktakes');
        Schema::dropIfExists('warehouse_transfers');
        Schema::dropIfExists('warehouse_stocks');
        Schema::dropIfExists('warehouses');
    }
};
