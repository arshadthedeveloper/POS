<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public $connection = 'tenant';

    public function up(): void
    {
        Schema::create('daily_sales_aggregates', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('tenant_id');
            $t->date('date');
            $t->foreignId('outlet_id')->constrained();
            $t->decimal('gross', 14, 4)->default(0);
            $t->decimal('discount', 14, 4)->default(0);
            $t->decimal('tax', 14, 4)->default(0);
            $t->decimal('tip', 14, 4)->default(0);
            $t->decimal('net', 14, 4)->default(0);
            $t->unsignedInteger('orders')->default(0);
            $t->decimal('units', 14, 4)->default(0);
            $t->timestamps();
            $t->unique(['tenant_id', 'date', 'outlet_id']);
        });

        Schema::create('daily_product_aggregates', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('tenant_id');
            $t->date('date');
            $t->foreignId('variant_id')->constrained('product_variants');
            $t->foreignId('outlet_id')->constrained();
            $t->decimal('qty', 14, 4)->default(0);
            $t->decimal('revenue', 14, 4)->default(0);
            $t->decimal('cost', 14, 4)->default(0);
            $t->timestamps();
            $t->unique(['tenant_id', 'date', 'variant_id', 'outlet_id']);
        });

        Schema::create('daily_kpi_snapshots', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('tenant_id');
            $t->date('date');
            $t->json('values');
            $t->timestamps();
            $t->unique(['tenant_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_kpi_snapshots');
        Schema::dropIfExists('daily_product_aggregates');
        Schema::dropIfExists('daily_sales_aggregates');
    }
};
