<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public $connection = 'tenant';

    public function up(): void
    {
        Schema::create('loyalty_programs', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('tenant_id');
            $t->string('name');
            $t->decimal('points_per_currency', 8, 4)->default(1);
            $t->decimal('redemption_value', 12, 4)->default(0.01);
            $t->json('rules')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->index('tenant_id');
        });

        Schema::create('loyalty_ledger', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('tenant_id');
            $t->foreignId('customer_id')->constrained();
            $t->foreignId('program_id')->nullable()->constrained('loyalty_programs');
            $t->string('type'); // earn | redeem | adjust | expire
            $t->decimal('points', 14, 4);
            $t->foreignId('order_id')->nullable()->constrained();
            $t->timestamp('expires_at')->nullable();
            $t->timestamps();
            $t->index(['tenant_id', 'customer_id']);
        });

        Schema::create('memberships', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('tenant_id');
            $t->foreignId('customer_id')->constrained();
            $t->string('plan');
            $t->string('status')->default('active');
            $t->timestamp('started_at');
            $t->timestamp('ends_at')->nullable();
            $t->timestamps();
        });

        Schema::create('customer_wallets', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('tenant_id');
            $t->foreignId('customer_id')->unique()->constrained();
            $t->string('currency', 3)->default('USD');
            $t->decimal('balance', 14, 4)->default(0);
            $t->timestamps();
        });

        Schema::create('wallet_transactions', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('tenant_id');
            $t->foreignId('wallet_id')->constrained('customer_wallets')->cascadeOnDelete();
            $t->string('type'); // credit | debit | refund
            $t->decimal('amount', 14, 4);
            $t->string('ref_type')->nullable();
            $t->unsignedBigInteger('ref_id')->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
            $t->index(['tenant_id', 'wallet_id']);
        });

        Schema::create('employees', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('tenant_id');
            $t->foreignId('user_id')->unique()->constrained();
            $t->string('code')->nullable();
            $t->string('designation')->nullable();
            $t->foreignId('outlet_id')->nullable()->constrained();
            $t->date('joined_at')->nullable();
            $t->decimal('base_salary', 12, 2)->default(0);
            $t->decimal('hourly_rate', 12, 2)->default(0);
            $t->timestamps();
            $t->softDeletes();
            $t->index(['tenant_id', 'outlet_id']);
        });

        Schema::create('attendance', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('tenant_id');
            $t->foreignId('employee_id')->constrained();
            $t->date('date');
            $t->timestamp('clock_in')->nullable();
            $t->timestamp('clock_out')->nullable();
            $t->string('source')->default('pos'); // pos | mobile | biometric
            $t->timestamps();
            $t->index(['tenant_id', 'employee_id', 'date']);
        });

        Schema::create('leaves', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('tenant_id');
            $t->foreignId('employee_id')->constrained();
            $t->string('type'); // sick | annual | unpaid | other
            $t->date('from');
            $t->date('to');
            $t->string('status')->default('pending'); // pending | approved | rejected
            $t->foreignId('approver_id')->nullable()->constrained('users');
            $t->text('notes')->nullable();
            $t->timestamps();
            $t->index(['tenant_id', 'employee_id', 'status']);
        });

        Schema::create('shifts', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('tenant_id');
            $t->foreignId('employee_id')->constrained();
            $t->foreignId('outlet_id')->constrained();
            $t->timestamp('start');
            $t->timestamp('end');
            $t->string('role')->nullable();
            $t->timestamps();
            $t->index(['tenant_id', 'employee_id', 'start']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shifts');
        Schema::dropIfExists('leaves');
        Schema::dropIfExists('attendance');
        Schema::dropIfExists('employees');
        Schema::dropIfExists('wallet_transactions');
        Schema::dropIfExists('customer_wallets');
        Schema::dropIfExists('memberships');
        Schema::dropIfExists('loyalty_ledger');
        Schema::dropIfExists('loyalty_programs');
    }
};
