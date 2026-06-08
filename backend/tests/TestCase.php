<?php

namespace Tests;

use App\Modules\Tenancy\Models\Tenant;
use App\Tenancy\TenantManager;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    protected function actingAsTenant(Tenant $tenant): static
    {
        app(TenantManager::class)->setCurrent($tenant);
        return $this;
    }
}
