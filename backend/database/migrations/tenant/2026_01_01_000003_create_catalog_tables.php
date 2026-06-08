<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public $connection = 'tenant';

    public function up(): void
    {
        Schema::create('tax_classes', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('tenant_id');
            $t->string('name');
            $t->boolean('inclusive')->default(false);
            $t->timestamps();
            $t->index('tenant_id');
        });

        Schema::create('tax_rates', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('tenant_id');
            $t->foreignId('tax_class_id')->constrained()->cascadeOnDelete();
            $t->string('jurisdiction');
            $t->decimal('rate', 8, 4); // e.g. 0.0875 for 8.75%
            $t->boolean('compound')->default(false);
            $t->timestamps();
            $t->index(['tenant_id', 'tax_class_id']);
        });

        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('tenant_id');
            $t->foreignId('parent_id')->nullable()->constrained('categories')->nullOnDelete();
            $t->string('name');
            $t->string('slug');
            $t->unsignedInteger('lft')->default(0);
            $t->unsignedInteger('rgt')->default(0);
            $t->unsignedInteger('depth')->default(0);
            $t->string('image_path')->nullable();
            $t->timestamps();
            $t->softDeletes();
            $t->unique(['tenant_id', 'slug']);
            $t->index(['tenant_id', 'lft', 'rgt']);
        });

        Schema::create('brands', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('tenant_id');
            $t->string('name');
            $t->string('slug');
            $t->string('logo_path')->nullable();
            $t->timestamps();
            $t->softDeletes();
            $t->unique(['tenant_id', 'slug']);
        });

        Schema::create('products', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('tenant_id');
            $t->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('brand_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('tax_class_id')->nullable()->constrained()->nullOnDelete();
            $t->string('type')->default('simple'); // simple | variant | service | composite
            $t->string('name');
            $t->string('slug');
            $t->text('description')->nullable();
            $t->boolean('track_inventory')->default(true);
            $t->boolean('is_active')->default(true);
            $t->unsignedInteger('version')->default(1);
            $t->json('meta')->nullable();
            $t->timestamps();
            $t->softDeletes();

            $t->unique(['tenant_id', 'slug']);
            $t->fullText(['name', 'description']);
            $t->index(['tenant_id', 'category_id']);
        });

        Schema::create('product_attributes', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('tenant_id');
            $t->string('name');
            $t->string('input_type')->default('select');
            $t->timestamps();
            $t->index('tenant_id');
        });

        Schema::create('product_attribute_values', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('tenant_id');
            $t->foreignId('attribute_id')->constrained('product_attributes')->cascadeOnDelete();
            $t->string('value');
            $t->timestamps();
            $t->index(['tenant_id', 'attribute_id']);
        });

        Schema::create('product_variants', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('tenant_id');
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->string('sku');
            $t->string('barcode')->nullable();
            $t->json('attributes')->nullable();
            $t->decimal('price', 12, 4);
            $t->decimal('cost', 12, 4)->default(0);
            $t->decimal('weight', 12, 4)->default(0);
            $t->boolean('is_default')->default(false);
            $t->timestamps();
            $t->softDeletes();
            $t->unique(['tenant_id', 'sku']);
            $t->index(['tenant_id', 'barcode']);
        });

        Schema::create('product_images', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('tenant_id');
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->string('path');
            $t->unsignedInteger('position')->default(0);
            $t->string('alt')->nullable();
            $t->timestamps();
            $t->index(['tenant_id', 'product_id']);
        });

        Schema::create('barcodes', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('tenant_id');
            $t->foreignId('variant_id')->constrained('product_variants')->cascadeOnDelete();
            $t->string('code');
            $t->string('type')->default('ean13'); // ean13 | upc | code128 | qr
            $t->timestamps();
            $t->unique(['tenant_id', 'code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('barcodes');
        Schema::dropIfExists('product_images');
        Schema::dropIfExists('product_variants');
        Schema::dropIfExists('product_attribute_values');
        Schema::dropIfExists('product_attributes');
        Schema::dropIfExists('products');
        Schema::dropIfExists('brands');
        Schema::dropIfExists('categories');
        Schema::dropIfExists('tax_rates');
        Schema::dropIfExists('tax_classes');
    }
};
