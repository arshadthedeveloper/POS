<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public $connection = 'tenant';

    public function up(): void
    {
        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('tenant_id');
            $t->string('name');
            $t->string('email');
            $t->string('phone')->nullable();
            $t->timestamp('email_verified_at')->nullable();
            $t->string('password');
            $t->string('locale', 8)->default('en');
            $t->string('timezone')->default('UTC');
            $t->string('status')->default('active'); // active | invited | disabled
            $t->text('two_factor_secret')->nullable();
            $t->text('two_factor_recovery_codes')->nullable();
            $t->string('avatar_path')->nullable();
            $t->timestamp('last_login_at')->nullable();
            $t->rememberToken();
            $t->timestamps();
            $t->softDeletes();

            $t->unique(['tenant_id', 'email']);
            $t->index(['tenant_id', 'status']);
        });

        Schema::create('user_devices', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('tenant_id');
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('platform'); // ios | android | web
            $t->string('push_token')->nullable();
            $t->string('fingerprint')->nullable();
            $t->string('user_agent')->nullable();
            $t->string('ip', 45)->nullable();
            $t->timestamp('last_seen_at')->nullable();
            $t->timestamp('revoked_at')->nullable();
            $t->timestamps();
            $t->index(['tenant_id', 'user_id']);
        });

        Schema::create('user_sessions', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('tenant_id');
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('device_id')->nullable()->constrained('user_devices');
            $t->string('ip', 45)->nullable();
            $t->string('user_agent')->nullable();
            $t->timestamp('last_seen_at')->nullable();
            $t->timestamp('revoked_at')->nullable();
            $t->timestamps();
            $t->index(['tenant_id', 'user_id']);
        });

        // Spatie permissions tables (tenant-scoped — add tenant_id manually so
        // we can multi-tenant the package's role+permission registry).
        Schema::create('roles', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('tenant_id')->nullable(); // null = system role
            $t->string('name');
            $t->string('guard_name')->default('web');
            $t->timestamps();
            $t->unique(['tenant_id', 'name', 'guard_name']);
        });

        Schema::create('permissions', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->string('guard_name')->default('web');
            $t->timestamps();
        });

        Schema::create('role_user', function (Blueprint $t) {
            $t->foreignId('role_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->primary(['role_id', 'user_id']);
        });

        Schema::create('permission_role', function (Blueprint $t) {
            $t->foreignId('permission_id')->constrained()->cascadeOnDelete();
            $t->foreignId('role_id')->constrained()->cascadeOnDelete();
            $t->primary(['permission_id', 'role_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permission_role');
        Schema::dropIfExists('role_user');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('user_sessions');
        Schema::dropIfExists('user_devices');
        Schema::dropIfExists('users');
    }
};
