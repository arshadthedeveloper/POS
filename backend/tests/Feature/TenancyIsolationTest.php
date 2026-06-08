<?php

use App\Modules\Catalog\Models\Product;
use App\Modules\Tenancy\Models\Tenant;
use App\Tenancy\TenantManager;
use Illuminate\Support\Str;

it('isolates rows between tenants via the BelongsToTenant global scope', function () {
    $a = Tenant::create(['uuid' => Str::uuid(), 'name' => 'A', 'subdomain' => 'a-' . Str::random(6)]);
    $b = Tenant::create(['uuid' => Str::uuid(), 'name' => 'B', 'subdomain' => 'b-' . Str::random(6)]);

    app(TenantManager::class)->setCurrent($a);
    $p1 = Product::create(['name' => 'A Latte', 'slug' => 'a-latte', 'type' => 'simple']);

    app(TenantManager::class)->setCurrent($b);
    $p2 = Product::create(['name' => 'B Latte', 'slug' => 'b-latte', 'type' => 'simple']);

    expect(Product::pluck('name')->all())->toEqual(['B Latte']);

    app(TenantManager::class)->setCurrent($a);
    expect(Product::pluck('name')->all())->toEqual(['A Latte']);

    // Cross-tenant read explicitly must be forbidden by app code.
    expect(fn () => Product::findOrFail($p2->id))->toThrow(Illuminate\Database\Eloquent\ModelNotFoundException::class);
});

it('refuses to mutate tenant_id once set', function () {
    $a = Tenant::create(['uuid' => Str::uuid(), 'name' => 'A', 'subdomain' => 'a-' . Str::random(6)]);
    $b = Tenant::create(['uuid' => Str::uuid(), 'name' => 'B', 'subdomain' => 'b-' . Str::random(6)]);

    app(TenantManager::class)->setCurrent($a);
    $p = Product::create(['name' => 'X', 'slug' => 'x', 'type' => 'simple']);

    $p->tenant_id = $b->id;
    expect(fn () => $p->save())->toThrow(RuntimeException::class);
});
