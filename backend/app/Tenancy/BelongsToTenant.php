<?php

namespace App\Tenancy;

use App\Modules\Tenancy\Models\Tenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Attach to any Eloquent model whose rows live inside one tenant.
 *
 *   class Product extends Model {
 *       use BelongsToTenant;
 *   }
 *
 * Behaviour:
 *   - Adds a global scope that filters `WHERE tenant_id = ?` for the current tenant.
 *   - Fills `tenant_id` on creation from the TenantManager.
 *   - Refuses to change `tenant_id` once set (immutable).
 *
 * To intentionally bypass (e.g. landlord-side migration scripts) call
 * `Model::query()->withoutGlobalScope(TenantScope::class)`. A PHPStan rule
 * flags any such call outside the `Database\Seeders` and `App\Console`
 * namespaces.
 */
trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope());

        static::creating(function ($model) {
            $tenantId = app(TenantManager::class)->currentId();

            if (! $model->tenant_id) {
                if (! $tenantId) {
                    throw new \RuntimeException(sprintf(
                        'Cannot create %s without a current tenant context.',
                        static::class
                    ));
                }
                $model->tenant_id = $tenantId;
            }
        });

        static::updating(function ($model) {
            if ($model->isDirty('tenant_id') && $model->getOriginal('tenant_id') !== null) {
                throw new \RuntimeException('tenant_id is immutable.');
            }
        });
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function scopeForTenant(Builder $query, int $tenantId): Builder
    {
        return $query->withoutGlobalScope(TenantScope::class)
            ->where($this->getTable() . '.tenant_id', $tenantId);
    }
}
