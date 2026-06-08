<?php

namespace App\Modules\Sales\Services;

use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Identity\Models\User;
use App\Modules\Inventory\Services\StockService;
use App\Modules\Sales\Events\OrderCompleted;
use App\Modules\Sales\Models\Order;
use App\Modules\Sales\Models\OrderItem;
use App\Modules\Sales\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Single transactional path for ringing up a sale.
 *
 *  - Reserves stock atomically (UPDATE ... WHERE on_hand >= qty).
 *  - Snapshots product name/sku/cost onto order_items so reports survive edits.
 *  - Records line-level discount + tax; recomputes totals on the server (never
 *    trusts client totals).
 *  - Persists payments and (when payments == total) marks the order completed.
 *  - Dispatches receipt + loyalty + KDS jobs asynchronously.
 */
class OrderService
{
    public function __construct(
        private StockService $stock,
        private PricingService $pricing,
        private OrderNumberGenerator $numberer,
    ) {}

    public function createFromCart(User $user, array $payload): Order
    {
        return DB::connection('tenant')->transaction(function () use ($user, $payload) {
            $order = new Order([
                'number'      => $this->numberer->next($payload['outlet_id']),
                'outlet_id'   => $payload['outlet_id'],
                'register_id' => $payload['register_id'] ?? null,
                'session_id'  => $payload['session_id'] ?? null,
                'customer_id' => $payload['customer_id'] ?? null,
                'user_id'     => $user->id,
                'table_id'    => $payload['table_id'] ?? null,
                'type'        => $payload['type'] ?? 'pos',
                'channel'     => $payload['channel'] ?? 'in_store',
                'status'      => 'open',
                'subtotal'    => 0,
                'discount'    => 0,
                'tax'         => 0,
                'tip'         => $payload['tip'] ?? 0,
                'total'       => 0,
                'currency'    => $payload['currency'] ?? (tenant()->currency ?? 'USD'),
                'notes'       => $payload['notes'] ?? null,
            ]);
            $order->save();

            $variantIds = collect($payload['items'])->pluck('variant_id')->all();
            $variants   = ProductVariant::whereIn('id', $variantIds)
                ->with(['product.taxClass.rates'])
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($payload['items'] as $line) {
                $variant = $variants[$line['variant_id']];

                $unitPrice = $this->pricing->unitPriceFor($variant, $line);
                $lineDisc  = $this->pricing->lineDiscount($unitPrice, $line, $variant);
                $lineTax   = $this->pricing->lineTax($unitPrice - $lineDisc, $variant, $order->outlet_id);
                $lineTotal = ($unitPrice * $line['qty']) - ($lineDisc * $line['qty']) + ($lineTax * $line['qty']);

                OrderItem::create([
                    'order_id'      => $order->id,
                    'variant_id'    => $variant->id,
                    'name_snapshot' => $variant->product->name . ($variant->is_default ? '' : ' (' . collect($variant->attributes ?? [])->implode('/') . ')'),
                    'sku_snapshot'  => $variant->sku,
                    'qty'           => $line['qty'],
                    'unit_price'    => $unitPrice,
                    'discount'      => $lineDisc * $line['qty'],
                    'tax'           => $lineTax  * $line['qty'],
                    'total'         => $lineTotal,
                    'cost_snapshot' => $variant->cost,
                    'modifiers'     => $line['modifiers'] ?? null,
                ]);

                if ($variant->product->track_inventory) {
                    $this->stock->decrement(
                        variant: $variant,
                        warehouseId: $this->stock->warehouseFor($order->outlet_id),
                        qty: $line['qty'],
                        refType: Order::class,
                        refId: $order->id,
                        userId: $user->id,
                    );
                }
            }

            $totals = $this->pricing->summarise($order, $payload['discounts'] ?? []);
            $order->fill($totals)->save();

            foreach (($payload['payments'] ?? []) as $p) {
                Payment::create([
                    'order_id'    => $order->id,
                    'method'      => $p['method'],
                    'amount'      => $p['amount'],
                    'currency'    => $order->currency,
                    'gateway'     => $p['gateway'] ?? null,
                    'gateway_ref' => $p['gateway_ref'] ?? null,
                    'status'      => $p['status'] ?? 'captured',
                    'meta'        => $p['meta'] ?? null,
                    'captured_at' => now(),
                ]);
            }

            if ($order->payments()->sum('amount') + 0.0001 >= $order->total) {
                $order->forceFill([
                    'status'       => 'completed',
                    'completed_at' => now(),
                ])->save();
            }

            event(new OrderCompleted($order));

            return $order;
        });
    }

    public function void(Order $order, User $user, string $reason): void
    {
        DB::connection('tenant')->transaction(function () use ($order, $user, $reason) {
            if ($order->status === 'void') {
                return;
            }

            foreach ($order->items as $item) {
                if ($item->variant?->product?->track_inventory) {
                    $this->stock->increment(
                        variant: $item->variant,
                        warehouseId: $this->stock->warehouseFor($order->outlet_id),
                        qty: $item->qty,
                        refType: Order::class . ':void',
                        refId: $order->id,
                        userId: $user->id,
                    );
                }
            }

            $order->forceFill([
                'status'    => 'void',
                'voided_at' => now(),
                'notes'     => trim(($order->notes ?? '') . "\nVoid reason: {$reason}"),
            ])->save();
        });
    }
}
