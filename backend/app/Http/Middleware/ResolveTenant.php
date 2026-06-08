<?php

namespace App\Http\Middleware;

use App\Tenancy\TenantManager;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Resolves the current tenant from (in order):
 *   1. X-Tenant-Id header (mobile / 3rd-party)
 *   2. tenant_id claim on a Sanctum personal access token
 *   3. Custom domain (Host header)
 *   4. Subdomain (Host header)
 *
 * Hosts listed in `tenancy.central_hosts` skip the resolver entirely (super-admin,
 * API root, marketing site).
 */
class ResolveTenant
{
    public function __construct(protected TenantManager $tenants) {}

    public function handle(Request $request, Closure $next)
    {
        $host = strtolower($request->getHost());

        if (in_array($host, array_map('strtolower', config('tenancy.central_hosts', [])), true)) {
            return $next($request);
        }

        $tenant = null;

        if ($headerTenant = $request->header('X-Tenant-Id')) {
            $tenant = \App\Modules\Tenancy\Models\Tenant::find($headerTenant);
        }

        if (! $tenant && $request->user() && $request->user()->tenant_id ?? null) {
            $tenant = \App\Modules\Tenancy\Models\Tenant::find($request->user()->tenant_id);
        }

        if (! $tenant) {
            $tenant = $this->tenants->resolveByHost($host);
        }

        if (! $tenant) {
            throw new NotFoundHttpException("Tenant not found for host [{$host}].");
        }

        if ($tenant->status === 'suspended') {
            throw new HttpException(423, 'Tenant is suspended.');
        }

        if ($tenant->status === 'deleting' || $tenant->status === 'deleted') {
            throw new NotFoundHttpException('Tenant is not available.');
        }

        $this->tenants->setCurrent($tenant);

        return $next($request);
    }
}
