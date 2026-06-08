<?php

namespace App\Modules\Identity\Models;

use App\Tenancy\BelongsToTenant;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, HasRoles, Notifiable, SoftDeletes, BelongsToTenant;

    protected $connection = 'tenant';

    protected $fillable = [
        'tenant_id', 'name', 'email', 'phone', 'password',
        'locale', 'timezone', 'status', 'two_factor_secret',
        'two_factor_recovery_codes', 'last_login_at', 'avatar_path',
    ];

    protected $hidden = [
        'password', 'remember_token',
        'two_factor_secret', 'two_factor_recovery_codes',
    ];

    protected $casts = [
        'email_verified_at'         => 'datetime',
        'last_login_at'             => 'datetime',
        'two_factor_recovery_codes' => 'encrypted:array',
        'two_factor_secret'         => 'encrypted',
        'password'                  => 'hashed',
    ];
}
