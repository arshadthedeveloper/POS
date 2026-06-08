<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public $connection = 'tenant';

    public function up(): void
    {
        Schema::create('suppliers', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('tenant_id');
            $t->string('name');
            $t->string('email')->nullable();
            $t->string('phone')->nullable();
            $t->json('address')->nullable();
            $t->string('payment_terms')->nullable();
            $t->timestamps();
            $t->softDeletes();
            $t->index('tenant_id');
        });

        Schema::create('stock_levels', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('tenant_id');
            $t->foreignId('variant_id')->constrained('product_variants')->cascadeOnDelete();
            $t->foreignId('warehouse_id')->constrained()->cascadeOnDelete();
            $t->decimal('on_hand', 14, 4)->default(0);
            $t->decimal('reserved', 14, 4)->default(0);
            $t->decimal('reorder_point', 14, 4)->default(0);
            $t->timestamps();
            $t->unique(['tenant_id', 'variant_id', 'warehouse_id']);
        });

        Schema::create('stock_movements', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('tenant_id');
            $t->foreignId('variant_id')->constrained('product_variants');
            $t->foreignId('warehouse_id')->constrained();
            $t->string('type'); // sale | purchase | adjustment | transfer_in | transfer_out | return
            $t->decimal('qty', 14, 4); // signed
            $t->decimal('unit_cost', 12, 4)->default(0);
            $t->string('ref_type')->nullable();
            $t->unsignedBigInteger('ref_id')->nullable();
            $t->foreignId('user_id')->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
            $t->index(['tenant_id', 'variant_id', 'created_at']);
            $t->index(['tenant_id', 'ref_type', 'ref_id']);
        });

        Schema::create('purchase_orders', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('tenant_id');
            $t->string('number')->unique();
            $t->foreignId('supplier_id')->constrained();
            $t->foreignId('warehouse_id')->constrained();
            $t->string('status')->default('draft'); // draft | sent | partial | closed | canceled
            $t->date('expected_at')->nullable();
            $t->decimal('subtotal', 14, 4)->default(0);
            $t->decimal('tax', 14, 4)->default(0);
            $t->decimal('total', 14, 4)->default(0);
            $t->text('notes')->nullable();
            $t->timestamps();
            $t->index(['tenant_id', 'status']);
        });

        Schema::create('purchase_order_items', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('tenant_id');
            $t->foreignId('purchase_order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('variant_id')->constrained('product_variants');
            $t->decimal('qty_ordered', 14, 4);
            $t->decimal('qty_received', 14, 4)->default(0);
            $t->decimal('unit_cost', 12, 4);
            $t->timestamps();
            $t->index(['tenant_id', 'purchase_order_id']);
        });

        Schema::create('stock_transfers', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('tenant_id');
            $t->foreignId('from_warehouse_id')->constrained('warehouses');
            $t->foreignId('to_warehouse_id')->constrained('warehouses');
            $t->string('status')->default('draft'); // draft | in_transit | received | canceled
            $t->timestamp('shipped_at')->nullable();
            $t->timestamp('received_at')->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
            $t->index('tenant_id');
        });

        Schema::create('stock_transfer_items', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('tenant_id');
            $t->foreignId('transfer_id')->constrained('stock_transfers')->cascadeOnDelete();
            $t->foreignId('variant_id')->constrained('product_variants');
            $t->decimal('qty', 14, 4);
            $t->timestamps();
        });

        Schema::create('inventory_adjustments', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('tenant_id');
            $t->foreignId('warehouse_id')->constrained();
            $t->string('reason'); // count, damage, loss, recount
            $t->text('notes')->nullable();
            $t->foreignId('user_id')->nullable();
            $t->timestamps();
            $t->index('tenant_id');
        });

        Schema::create('inventory_adjustment_items', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('tenant_id');
            $t->foreignId('adjustment_id')->constrained('inventory_adjustments')->cascadeOnDelete();
            $t->foreignId('variant_id')->constrained('product_variants');
            $t->decimal('qty', 14, 4); // signed
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_adjustment_items');
        Schema::dropIfExists('inventory_adjustments');
        Schema::dropIfExists('stock_transfer_items');
        Schema::dropIfExists('stock_transfers');
        Schema::dropIfExists('purchase_order_items');
        Schema::dropIfExists('purchase_orders');
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('stock_levels');
        Schema::dropIfExists('suppliers');
    }
};
