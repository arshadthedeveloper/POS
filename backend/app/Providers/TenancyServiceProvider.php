<?php

namespace App\Providers;

use App\Tenancy\TenantManager;
use Illuminate\Support\ServiceProvider;

class TenancyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(TenantManager::class, fn () => new TenantManager());

        if (! function_exists('tenant')) {
            require_once __DIR__ . '/../Support/tenant_helpers.php';
        }
    }

    public function boot(): void
    {
        // Re-bind tenant context onto every queued job so async work runs in
        // the right scope.
        \Illuminate\Queue\Events\JobProcessing::class && \Illuminate\Support\Facades\Queue::before(
            function (\Illuminate\Queue\Events\JobProcessing $event) {
                $payload   = $event->job->payload();
                $tenantId  = $payload['tenant_id'] ?? null;

                if ($tenantId) {
                    $tenant = \App\Modules\Tenancy\Models\Tenant::find($tenantId);
                    if ($tenant) {
                        app(TenantManager::class)->setCurrent($tenant);
                    }
                }
            }
        );

        \Illuminate\Support\Facades\Queue::after(function () {
            app(TenantManager::class)->forget();
        });
    }
}
