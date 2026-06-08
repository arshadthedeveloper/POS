<?php

namespace App\Http\Middleware;

use App\Modules\Billing\Services\FeatureGate;
use App\Tenancy\TenantManager;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Enforce per-plan entitlements on routes. Attach as:
 *
 *   Route::post('/outlets', ...)->middleware('plan:outlets.create');
 *
 * The feature key is resolved via FeatureGate which reads the active
 * subscription's plan + add-ons.
 */
class EnforcePlanLimits
{
    public function __construct(
        protected TenantManager $tenants,
        protected FeatureGate $gate,
    ) {}

    public function handle(Request $request, Closure $next, string $feature)
    {
        $tenant = $this->tenants->current();

        if (! $tenant) {
            throw new HttpException(403, 'No tenant in context.');
        }

        if (! $this->gate->allows($tenant, $feature, $request)) {
            throw new HttpException(402, "Plan does not include feature [{$feature}].");
        }

        return $next($request);
    }
}
