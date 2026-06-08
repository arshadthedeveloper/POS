<?php

namespace App\Tenancy;

use App\Modules\Tenancy\Models\Tenant;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;

/**
 * Holds the current tenant for the lifetime of a request or queued job.
 *
 * Set by the ResolveTenant middleware (HTTP) and the BindTenantToJob middleware
 * (queue). Read everywhere else via:
 *
 *     app(TenantManager::class)->current();
 *     // or shorthand:
 *     tenant();
 */
class TenantManager
{
    protected ?Tenant $current = null;

    public function setCurrent(?Tenant $tenant): void
    {
        $this->current = $tenant;

        if ($tenant && $tenant->hasDedicatedDatabase()) {
            Config::set('database.connections.tenant', $tenant->connectionConfig());
            DB::purge('tenant');
        }
    }

    public function current(): ?Tenant
    {
        return $this->current;
    }

    public function currentId(): ?int
    {
        return $this->current?->id;
    }

    public function forget(): void
    {
        $this->current = null;
    }

    /**
     * Resolve a tenant by hostname (subdomain or custom domain) with caching.
     */
    public function resolveByHost(string $host): ?Tenant
    {
        $host = strtolower($host);

        return Cache::remember(
            "tenancy:host:{$host}",
            config('tenancy.host_cache_ttl', 600),
            fn () => Tenant::query()
                ->where('custom_domain', $host)
                ->orWhere(function ($q) use ($host) {
                    $subdomain = $this->extractSubdomain($host);
                    if ($subdomain) {
                        $q->where('subdomain', $subdomain);
                    }
                })
                ->first()
        );
    }

    protected function extractSubdomain(string $host): ?string
    {
        $central = config('tenancy.central_domain');
        if (! $central) {
            return null;
        }
        if (! str_ends_with($host, '.' . $central)) {
            return null;
        }
        $sub = substr($host, 0, -strlen('.' . $central));
        // disallow nested subdomains for the tenant resolver
        if (str_contains($sub, '.')) {
            return null;
        }
        return $sub;
    }
}
