<?php

namespace App\Modules\Inventory\Services;

use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Inventory\Models\StockLevel;
use App\Modules\Inventory\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

class StockService
{
    /**
     * Atomically decrement on_hand. Returns the updated row or throws if the
     * decrement would take stock below zero.
     */
    public function decrement(
        ProductVariant $variant,
        int $warehouseId,
        float $qty,
        string $refType,
        int $refId,
        ?int $userId = null,
    ): StockLevel {
        $updated = DB::connection('tenant')->table('stock_levels')
            ->where('tenant_id', tenant_id())
            ->where('variant_id', $variant->id)
            ->where('warehouse_id', $warehouseId)
            ->where('on_hand', '>=', $qty)
            ->decrement('on_hand', $qty);

        if (! $updated) {
            throw new HttpException(409, "Insufficient stock for SKU {$variant->sku}.");
        }

        StockMovement::create([
            'variant_id'   => $variant->id,
            'warehouse_id' => $warehouseId,
            'type'         => 'sale',
            'qty'          => -$qty,
            'unit_cost'    => $variant->cost,
            'ref_type'     => $refType,
            'ref_id'       => $refId,
            'user_id'      => $userId,
        ]);

        return StockLevel::where([
            'variant_id'   => $variant->id,
            'warehouse_id' => $warehouseId,
        ])->first();
    }

    public function increment(
        ProductVariant $variant,
        int $warehouseId,
        float $qty,
        string $refType,
        int $refId,
        ?int $userId = null,
    ): StockLevel {
        DB::connection('tenant')->table('stock_levels')
            ->updateOrInsert(
                ['tenant_id' => tenant_id(), 'variant_id' => $variant->id, 'warehouse_id' => $warehouseId],
                ['on_hand' => DB::raw("COALESCE(on_hand,0) + {$qty}"), 'updated_at' => now()],
            );

        StockMovement::create([
            'variant_id'   => $variant->id,
            'warehouse_id' => $warehouseId,
            'type'         => str_contains($refType, 'transfer') ? 'transfer_in' : 'return',
            'qty'          => $qty,
            'unit_cost'    => $variant->cost,
            'ref_type'     => $refType,
            'ref_id'       => $refId,
            'user_id'      => $userId,
        ]);

        return StockLevel::where([
            'variant_id'   => $variant->id,
            'warehouse_id' => $warehouseId,
        ])->first();
    }

    /**
     * Default-warehouse-for-outlet lookup, cached for the request.
     */
    public function warehouseFor(int $outletId): int
    {
        static $cache = [];

        return $cache[$outletId] ??= (int) DB::connection('tenant')->table('outlets')
            ->where('id', $outletId)
            ->value('default_warehouse_id')
            ?: DB::connection('tenant')->table('warehouses')
                ->where('outlet_id', $outletId)
                ->orderBy('id')
                ->value('id');
    }
}
