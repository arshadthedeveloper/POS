<?php

use App\Modules\Tenancy\Models\Tenant;
use App\Tenancy\TenantManager;

if (! function_exists('tenant')) {
    /**
     * Shortcut to the current tenant.
     */
    function tenant(): ?Tenant
    {
        return app(TenantManager::class)->current();
    }
}

if (! function_exists('tenant_id')) {
    function tenant_id(): ?int
    {
        return app(TenantManager::class)->currentId();
    }
}
