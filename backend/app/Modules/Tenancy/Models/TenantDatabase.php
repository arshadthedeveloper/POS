<?php

namespace App\Modules\Tenancy\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenantDatabase extends Model
{
    protected $connection = 'landlord';

    protected $fillable = [
        'tenant_id', 'host', 'port', 'database', 'username',
        'password_encrypted', 'region', 'kms_key_arn',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
