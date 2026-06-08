<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public $connection = 'tenant';

    public function up(): void
    {
        // Restaurant
        Schema::create('tables', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('tenant_id');
            $t->foreignId('outlet_id')->constrained();
            $t->string('name');
            $t->string('area')->nullable();
            $t->unsignedInteger('seats')->default(2);
            $t->string('status')->default('available'); // available | seated | ordered | ready | served | cleaning
            $t->string('qr_token')->unique();
            $t->timestamps();
            $t->index(['tenant_id', 'outlet_id', 'status']);
        });

        Schema::create('menu_modifiers', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('tenant_id');
            $t->string('name');
            $t->boolean('required')->default(false);
            $t->boolean('multi_select')->default(false);
            $t->timestamps();
        });

        Schema::create('modifier_options', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('tenant_id');
            $t->foreignId('modifier_id')->constrained('menu_modifiers')->cascadeOnDelete();
            $t->string('name');
            $t->decimal('price_delta', 12, 4)->default(0);
            $t->timestamps();
        });

        Schema::create('product_modifiers', function (Blueprint $t) {
            $t->unsignedBigInteger('tenant_id');
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->foreignId('modifier_id')->constrained('menu_modifiers')->cascadeOnDelete();
            $t->primary(['product_id', 'modifier_id']);
        });

        Schema::create('kds_stations', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('tenant_id');
            $t->foreignId('outlet_id')->constrained();
            $t->string('name');
            $t->json('prints_categories')->nullable();
            $t->timestamps();
        });

        Schema::create('kds_tickets', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('tenant_id');
            $t->foreignId('order_id')->constrained();
            $t->foreignId('station_id')->constrained('kds_stations');
            $t->string('status')->default('new'); // new | firing | ready | served | bumped
            $t->timestamp('fired_at')->nullable();
            $t->timestamp('ready_at')->nullable();
            $t->timestamp('served_at')->nullable();
            $t->json('items')->nullable();
            $t->timestamps();
            $t->index(['tenant_id', 'station_id', 'status']);
        });

        // Website (CMS / storefront builder)
        Schema::create('websites', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('tenant_id');
            $t->string('theme_id')->default('default');
            $t->string('domain')->nullable();
            $t->string('status')->default('draft'); // draft | published
            $t->json('settings')->nullable();
            $t->timestamps();
            $t->index('tenant_id');
        });

        Schema::create('website_pages', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('tenant_id');
            $t->foreignId('website_id')->constrained()->cascadeOnDelete();
            $t->string('slug');
            $t->string('title');
            $t->json('blocks');
            $t->json('seo')->nullable();
            $t->string('status')->default('draft');
            $t->timestamps();
            $t->unique(['tenant_id', 'website_id', 'slug']);
        });

        Schema::create('website_posts', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('tenant_id');
            $t->foreignId('website_id')->constrained()->cascadeOnDelete();
            $t->string('slug');
            $t->string('title');
            $t->longText('body');
            $t->json('seo')->nullable();
            $t->string('status')->default('draft');
            $t->timestamp('published_at')->nullable();
            $t->timestamps();
            $t->unique(['tenant_id', 'website_id', 'slug']);
        });

        Schema::create('website_form_submissions', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('tenant_id');
            $t->foreignId('website_id')->constrained();
            $t->string('form_key')->default('contact');
            $t->json('payload');
            $t->string('ip', 45)->nullable();
            $t->timestamps();
        });

        // Marketing
        Schema::create('audiences', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('tenant_id');
            $t->string('name');
            $t->json('filter');
            $t->unsignedInteger('count_cached')->default(0);
            $t->timestamps();
        });

        Schema::create('campaigns', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('tenant_id');
            $t->string('name');
            $t->string('type'); // email | sms | whatsapp
            $t->foreignId('audience_id')->nullable()->constrained();
            $t->string('subject')->nullable();
            $t->longText('body');
            $t->string('status')->default('draft'); // draft | scheduled | sending | sent | failed
            $t->timestamp('schedule_at')->nullable();
            $t->timestamp('sent_at')->nullable();
            $t->json('stats')->nullable();
            $t->timestamps();
            $t->index(['tenant_id', 'status']);
        });

        Schema::create('notification_log', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('tenant_id');
            $t->string('channel'); // email | sms | whatsapp | push
            $t->string('template')->nullable();
            $t->string('recipient');
            $t->string('status'); // sent | delivered | bounced | failed
            $t->string('provider_ref')->nullable();
            $t->text('error')->nullable();
            $t->json('meta')->nullable();
            $t->timestamps();
            $t->index(['tenant_id', 'channel', 'status']);
            $t->index('created_at');
        });

        // Webhooks
        Schema::create('webhook_endpoints', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('tenant_id');
            $t->string('url');
            $t->json('events');
            $t->string('secret');
            $t->string('status')->default('active'); // active | paused
            $t->timestamps();
            $t->index('tenant_id');
        });

        Schema::create('webhook_deliveries', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('tenant_id');
            $t->foreignId('endpoint_id')->constrained('webhook_endpoints')->cascadeOnDelete();
            $t->string('event');
            $t->json('payload');
            $t->unsignedSmallInteger('response_status')->nullable();
            $t->unsignedInteger('attempts')->default(0);
            $t->timestamp('next_attempt_at')->nullable();
            $t->timestamp('delivered_at')->nullable();
            $t->text('last_error')->nullable();
            $t->timestamps();
            $t->index(['tenant_id', 'endpoint_id']);
            $t->index('next_attempt_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('webhook_deliveries');
        Schema::dropIfExists('webhook_endpoints');
        Schema::dropIfExists('notification_log');
        Schema::dropIfExists('campaigns');
        Schema::dropIfExists('audiences');
        Schema::dropIfExists('website_form_submissions');
        Schema::dropIfExists('website_posts');
        Schema::dropIfExists('website_pages');
        Schema::dropIfExists('websites');
        Schema::dropIfExists('kds_tickets');
        Schema::dropIfExists('kds_stations');
        Schema::dropIfExists('product_modifiers');
        Schema::dropIfExists('modifier_options');
        Schema::dropIfExists('menu_modifiers');
        Schema::dropIfExists('tables');
    }
};
