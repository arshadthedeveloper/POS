<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public $connection = 'tenant';

    public function up(): void
    {
        Schema::create('pos_sessions', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('tenant_id');
            $t->foreignId('register_id')->constrained();
            $t->foreignId('user_id')->constrained('users');
            $t->timestamp('opened_at');
            $t->timestamp('closed_at')->nullable();
            $t->decimal('opening_float', 12, 2)->default(0);
            $t->decimal('closing_float', 12, 2)->nullable();
            $t->decimal('expected_cash', 12, 2)->nullable();
            $t->decimal('cash_variance', 12, 2)->nullable();
            $t->string('status')->default('open'); // open | closed
            $t->text('notes')->nullable();
            $t->timestamps();
            $t->index(['tenant_id', 'register_id', 'status']);
        });

        Schema::create('customers', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('tenant_id');
            $t->string('name');
            $t->string('email')->nullable();
            $t->string('phone')->nullable();
            $t->date('dob')->nullable();
            $t->json('address')->nullable();
            $t->json('tags')->nullable();
            $t->foreignId('default_outlet_id')->nullable()->constrained('outlets')->nullOnDelete();
            $t->unsignedInteger('total_orders')->default(0);
            $t->decimal('total_spent', 14, 2)->default(0);
            $t->timestamp('last_purchased_at')->nullable();
            $t->timestamps();
            $t->softDeletes();
            $t->index(['tenant_id', 'phone']);
            $t->index(['tenant_id', 'email']);
            $t->fullText(['name', 'email', 'phone']);
        });

        Schema::create('orders', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('tenant_id');
            $t->string('number');
            $t->foreignId('outlet_id')->constrained();
            $t->foreignId('register_id')->nullable()->constrained();
            $t->foreignId('session_id')->nullable()->constrained('pos_sessions');
            $t->foreignId('customer_id')->nullable()->constrained();
            $t->foreignId('user_id')->nullable()->constrained('users'); // cashier
            $t->foreignId('table_id')->nullable();
            $t->string('type')->default('pos'); // pos | qr | online | table
            $t->string('channel')->default('in_store');
            $t->string('status'); // open | completed | void | refunded | partially_refunded
            $t->decimal('subtotal', 14, 4);
            $t->decimal('discount', 14, 4)->default(0);
            $t->decimal('tax', 14, 4)->default(0);
            $t->decimal('tip', 14, 4)->default(0);
            $t->decimal('total', 14, 4);
            $t->string('currency', 3)->default('USD');
            $t->text('notes')->nullable();
            $t->timestamp('completed_at')->nullable();
            $t->timestamp('voided_at')->nullable();
            $t->timestamps();

            $t->unique(['tenant_id', 'number']);
            $t->index(['tenant_id', 'status', 'completed_at']);
            $t->index(['tenant_id', 'customer_id', 'created_at']);
        });

        Schema::create('order_items', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('tenant_id');
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('variant_id')->constrained('product_variants');
            $t->string('name_snapshot');
            $t->string('sku_snapshot')->nullable();
            $t->decimal('qty', 14, 4);
            $t->decimal('unit_price', 12, 4);
            $t->decimal('discount', 14, 4)->default(0);
            $t->decimal('tax', 14, 4)->default(0);
            $t->decimal('total', 14, 4);
            $t->decimal('cost_snapshot', 12, 4)->default(0);
            $t->json('modifiers')->nullable();
            $t->timestamps();
            $t->index(['tenant_id', 'order_id']);
        });

        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('tenant_id');
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->string('method'); // cash | card | upi | wallet | giftcard
            $t->decimal('amount', 14, 4);
            $t->string('currency', 3)->default('USD');
            $t->string('gateway')->nullable(); // stripe | adyen | manual
            $t->string('gateway_ref')->nullable();
            $t->string('status')->default('captured'); // pending | captured | failed | refunded
            $t->json('meta')->nullable();
            $t->timestamp('captured_at')->nullable();
            $t->timestamps();
            $t->index(['tenant_id', 'order_id']);
            $t->index(['tenant_id', 'captured_at']);
        });

        Schema::create('refunds', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('tenant_id');
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('payment_id')->nullable()->constrained();
            $t->decimal('amount', 14, 4);
            $t->string('method');
            $t->string('reason')->nullable();
            $t->string('gateway_ref')->nullable();
            $t->foreignId('processed_by')->nullable()->constrained('users');
            $t->timestamp('processed_at')->nullable();
            $t->timestamps();
            $t->index(['tenant_id', 'order_id']);
        });

        Schema::create('returns', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('tenant_id');
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->string('status')->default('pending'); // pending | accepted | rejected
            $t->text('reason')->nullable();
            $t->foreignId('processed_by')->nullable()->constrained('users');
            $t->timestamps();
        });

        Schema::create('return_items', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('tenant_id');
            $t->foreignId('return_id')->constrained('returns')->cascadeOnDelete();
            $t->foreignId('order_item_id')->constrained();
            $t->decimal('qty', 14, 4);
            $t->decimal('refund_amount', 14, 4);
            $t->timestamps();
        });

        Schema::create('gift_cards', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('tenant_id');
            $t->string('code');
            $t->decimal('balance', 14, 4);
            $t->string('currency', 3)->default('USD');
            $t->string('status')->default('active'); // active | redeemed | expired | disabled
            $t->timestamp('expires_at')->nullable();
            $t->timestamps();
            $t->unique(['tenant_id', 'code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gift_cards');
        Schema::dropIfExists('return_items');
        Schema::dropIfExists('returns');
        Schema::dropIfExists('refunds');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('customers');
        Schema::dropIfExists('pos_sessions');
    }
};
