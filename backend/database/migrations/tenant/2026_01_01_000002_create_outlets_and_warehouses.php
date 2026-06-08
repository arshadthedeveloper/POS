<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public $connection = 'tenant';

    public function up(): void
    {
        Schema::create('outlets', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('tenant_id');
            $t->string('name');
            $t->json('address')->nullable();
            $t->string('phone')->nullable();
            $t->string('currency', 3)->default('USD');
            $t->string('timezone')->default('UTC');
            $t->string('tax_class')->nullable();
            $t->boolean('is_default')->default(false);
            $t->unsignedBigInteger('default_warehouse_id')->nullable();
            $t->unsignedInteger('next_order_number')->default(1);
            $t->json('settings')->nullable();
            $t->timestamps();
            $t->softDeletes();
            $t->index(['tenant_id']);
        });

        Schema::create('warehouses', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('tenant_id');
            $t->foreignId('outlet_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name');
            $t->string('type')->default('outlet'); // main | outlet | transit
            $t->json('address')->nullable();
            $t->timestamps();
            $t->softDeletes();
            $t->index(['tenant_id', 'outlet_id']);
        });

        Schema::create('registers', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('tenant_id');
            $t->foreignId('outlet_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('default_printer')->nullable();
            $t->timestamps();
            $t->softDeletes();
            $t->index(['tenant_id', 'outlet_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registers');
        Schema::dropIfExists('warehouses');
        Schema::dropIfExists('outlets');
    }
};
