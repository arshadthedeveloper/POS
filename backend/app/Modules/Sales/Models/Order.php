<?php

namespace App\Modules\Sales\Models;

use App\Modules\Customers\Models\Customer;
use App\Modules\Identity\Models\User;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use HasFactory, BelongsToTenant;

    protected $connection = 'tenant';

    protected $fillable = [
        'tenant_id', 'number', 'outlet_id', 'register_id', 'session_id', 'customer_id',
        'user_id', 'table_id', 'type', 'channel', 'status',
        'subtotal', 'discount', 'tax', 'tip', 'total', 'currency',
        'notes', 'completed_at', 'voided_at',
    ];

    protected $casts = [
        'subtotal'     => 'decimal:4',
        'discount'     => 'decimal:4',
        'tax'          => 'decimal:4',
        'tip'          => 'decimal:4',
        'total'        => 'decimal:4',
        'completed_at' => 'datetime',
        'voided_at'    => 'datetime',
    ];

    public function items(): HasMany     { return $this->hasMany(OrderItem::class); }
    public function payments(): HasMany  { return $this->hasMany(Payment::class); }
    public function refunds(): HasMany   { return $this->hasMany(Refund::class); }
    public function customer(): BelongsTo { return $this->belongsTo(Customer::class); }
    public function cashier(): BelongsTo  { return $this->belongsTo(User::class, 'user_id'); }
}
