<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public $connection = 'landlord';

    public function up(): void
    {
        Schema::create('plans', function (Blueprint $t) {
            $t->id();
            $t->string('slug')->unique();
            $t->string('name');
            $t->string('description')->nullable();
            $t->decimal('price_monthly', 10, 2);
            $t->decimal('price_yearly', 10, 2);
            $t->string('currency', 3)->default('USD');
            $t->unsignedInteger('trial_days')->default(14);
            $t->boolean('is_public')->default(true);
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('plan_features', function (Blueprint $t) {
            $t->id();
            $t->foreignId('plan_id')->constrained()->cascadeOnDelete();
            $t->string('key');                // e.g. limits.outlets, modules.kds
            $t->string('value');              // numeric, "unlimited", boolean
            $t->timestamps();
            $t->unique(['plan_id', 'key']);
        });

        Schema::create('subscriptions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('plan_id')->constrained();
            $t->string('status');             // trialing, active, past_due, canceled
            $t->string('billing_cycle');      // monthly | yearly
            $t->string('stripe_subscription_id')->nullable()->unique();
            $t->timestamp('trial_ends_at')->nullable();
            $t->timestamp('current_period_start')->nullable();
            $t->timestamp('current_period_end')->nullable();
            $t->timestamp('canceled_at')->nullable();
            $t->json('add_ons')->nullable();
            $t->timestamps();

            $t->index(['tenant_id', 'status']);
        });

        Schema::create('coupons', function (Blueprint $t) {
            $t->id();
            $t->string('code')->unique();
            $t->string('type'); // percent | fixed
            $t->decimal('value', 10, 2);
            $t->string('currency', 3)->nullable();
            $t->string('duration')->default('once'); // once | forever | repeating
            $t->unsignedInteger('duration_in_months')->nullable();
            $t->unsignedInteger('max_redemptions')->nullable();
            $t->unsignedInteger('times_redeemed')->default(0);
            $t->timestamp('expires_at')->nullable();
            $t->json('applies_to_plans')->nullable();
            $t->timestamps();
        });

        Schema::create('invoices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('subscription_id')->nullable()->constrained();
            $t->string('number')->unique();
            $t->string('status'); // draft, open, paid, void, uncollectible
            $t->decimal('subtotal', 12, 2);
            $t->decimal('discount', 12, 2)->default(0);
            $t->decimal('tax', 12, 2)->default(0);
            $t->decimal('total', 12, 2);
            $t->string('currency', 3)->default('USD');
            $t->string('stripe_invoice_id')->nullable()->unique();
            $t->timestamp('issued_at');
            $t->timestamp('due_at')->nullable();
            $t->timestamp('paid_at')->nullable();
            $t->json('line_items');
            $t->timestamps();

            $t->index(['tenant_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('coupons');
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('plan_features');
        Schema::dropIfExists('plans');
    }
};
