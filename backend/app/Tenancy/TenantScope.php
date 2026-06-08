<?php

namespace App\Tenancy;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class TenantScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $tenantId = app(TenantManager::class)->currentId();

        // No tenant in scope (e.g. landlord / super-admin routes): we deliberately
        // skip filtering. Controllers in those contexts must use the landlord
        // connection or call ->forTenant($id) explicitly.
        if (! $tenantId) {
            return;
        }

        $builder->where($model->getTable() . '.tenant_id', $tenantId);
    }
}
