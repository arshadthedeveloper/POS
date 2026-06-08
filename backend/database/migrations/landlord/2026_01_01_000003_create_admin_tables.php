<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public $connection = 'landlord';

    public function up(): void
    {
        Schema::create('super_admins', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('email')->unique();
            $t->string('password');
            $t->string('two_factor_secret')->nullable();
            $t->json('two_factor_recovery_codes')->nullable();
            $t->timestamp('last_login_at')->nullable();
            $t->timestamps();
        });

        Schema::create('support_tickets', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $t->string('subject');
            $t->text('description');
            $t->string('priority')->default('normal'); // low | normal | high | urgent
            $t->string('status')->default('open');     // open | pending | resolved | closed
            $t->foreignId('assignee_id')->nullable()->constrained('super_admins');
            $t->timestamps();
            $t->index(['tenant_id', 'status']);
        });

        Schema::create('support_messages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('ticket_id')->constrained('support_tickets')->cascadeOnDelete();
            $t->string('author_type'); // tenant | super_admin
            $t->unsignedBigInteger('author_id');
            $t->text('body');
            $t->json('attachments')->nullable();
            $t->timestamps();
        });

        Schema::create('audit_log', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->nullable()->constrained()->nullOnDelete();
            $t->string('actor_type')->nullable(); // user | super_admin | system
            $t->unsignedBigInteger('actor_id')->nullable();
            $t->string('event');                  // auth.login, billing.upgrade, sales.refund
            $t->string('subject_type')->nullable();
            $t->unsignedBigInteger('subject_id')->nullable();
            $t->json('payload')->nullable();
            $t->string('ip')->nullable();
            $t->string('user_agent')->nullable();
            $t->string('prev_hash', 64)->nullable();
            $t->string('hash', 64);
            $t->timestamp('occurred_at')->useCurrent();
            $t->index(['tenant_id', 'event', 'occurred_at']);
            $t->index('occurred_at');
        });

        Schema::create('system_settings', function (Blueprint $t) {
            $t->string('key')->primary();
            $t->json('value');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_settings');
        Schema::dropIfExists('audit_log');
        Schema::dropIfExists('support_messages');
        Schema::dropIfExists('support_tickets');
        Schema::dropIfExists('super_admins');
    }
};
