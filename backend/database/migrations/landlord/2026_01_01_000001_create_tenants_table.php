<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public $connection = 'landlord';

    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $t) {
            $t->id();
            $t->uuid('uuid')->unique();
            $t->string('name');
            $t->string('subdomain')->unique();
            $t->string('custom_domain')->nullable()->unique();
            $t->string('status')->default('active');
            $t->string('country', 2)->nullable();
            $t->string('currency', 3)->default('USD');
            $t->string('timezone')->default('UTC');
            $t->string('locale', 8)->default('en');
            $t->json('feature_flags')->nullable();
            $t->json('settings')->nullable();
            $t->timestamp('trial_ends_at')->nullable();
            $t->timestamp('suspended_at')->nullable();
            $t->timestamps();
            $t->softDeletes();

            $t->index('status');
        });

        Schema::create('tenant_databases', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->unique()->constrained()->cascadeOnDelete();
            $t->string('host');
            $t->unsignedSmallInteger('port')->default(3306);
            $t->string('database');
            $t->string('username');
            $t->text('password_encrypted');
            $t->string('region')->nullable();
            $t->string('kms_key_arn')->nullable();
            $t->timestamps();
        });

        Schema::create('tenant_custom_domains', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $t->string('domain')->unique();
            $t->string('status')->default('pending_dns');
            $t->timestamp('verified_at')->nullable();
            $t->string('cert_arn')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_custom_domains');
        Schema::dropIfExists('tenant_databases');
        Schema::dropIfExists('tenants');
    }
};
