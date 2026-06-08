<?php

namespace App\Modules\Tenancy\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenantCustomDomain extends Model
{
    protected $connection = 'landlord';

    protected $fillable = ['tenant_id', 'domain', 'status', 'verified_at', 'cert_arn'];

    protected $casts = ['verified_at' => 'datetime'];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
