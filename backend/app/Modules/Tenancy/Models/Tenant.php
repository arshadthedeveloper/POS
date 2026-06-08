<?php

namespace App\Modules\Tenancy\Models;

use App\Modules\Billing\Models\Subscription;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Tenant extends Model
{
    use HasFactory;

    protected $connection = 'landlord';

    protected $fillable = [
        'uuid', 'name', 'subdomain', 'custom_domain', 'status',
        'country', 'currency', 'timezone', 'locale',
        'feature_flags', 'settings', 'suspended_at',
    ];

    protected $casts = [
        'feature_flags' => 'array',
        'settings'      => 'array',
        'suspended_at'  => 'datetime',
    ];

    public function subscription(): HasOne
    {
        return $this->hasOne(Subscription::class)->latestOfMany();
    }

    public function database(): HasOne
    {
        return $this->hasOne(TenantDatabase::class);
    }

    public function customDomains(): HasMany
    {
        return $this->hasMany(TenantCustomDomain::class);
    }

    public function hasDedicatedDatabase(): bool
    {
        return $this->database()->exists();
    }

    /**
     * Return the connection config array for `database.connections.tenant`
     * when this tenant is on a dedicated DB.
     */
    public function connectionConfig(): array
    {
        $db = $this->database;

        return array_merge(config('database.connections.tenant'), [
            'host'     => $db->host,
            'port'     => $db->port,
            'database' => $db->database,
            'username' => $db->username,
            'password' => decrypt($db->password_encrypted),
        ]);
    }

    public function isSuspended(): bool
    {
        return $this->status === 'suspended';
    }
}
