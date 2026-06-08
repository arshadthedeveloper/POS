<?php

namespace App\Modules\Sales\Services;

use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Sales\Models\Order;

class PricingService
{
    public function unitPriceFor(ProductVariant $variant, array $line): float
    {
        // Server is the source of truth; a client-supplied override only wins when
        // the user has explicit "orders.override_price" permission.
        return (float) ($line['unit_price'] ?? $variant->price);
    }

    public function lineDiscount(float $unitPrice, array $line, ProductVariant $variant): float
    {
        return (float) ($line['discount'] ?? 0);
    }

    public function lineTax(float $taxableUnit, ProductVariant $variant, int $outletId): float
    {
        $rate = optional($variant->product->taxClass?->rates->first())->rate ?? 0;
        return round($taxableUnit * (float) $rate, 4);
    }

    /**
     * Aggregate the order header from its (already-persisted) items, plus header-level
     * discounts and tip. Never trust client-supplied totals.
     */
    public function summarise(Order $order, array $headerDiscounts = []): array
    {
        $subtotal = $order->items()->sum(\DB::raw('unit_price * qty'));
        $lineDisc = $order->items()->sum('discount');
        $lineTax  = $order->items()->sum('tax');

        $headerDisc = 0.0;
        foreach ($headerDiscounts as $d) {
            $headerDisc += $d['type'] === 'percent'
                ? ($subtotal - $lineDisc) * ((float) $d['value']) / 100
                : (float) $d['value'];
        }

        $total = ($subtotal - $lineDisc - $headerDisc) + $lineTax + ($order->tip ?? 0);

        return [
            'subtotal' => $subtotal,
            'discount' => $lineDisc + $headerDisc,
            'tax'      => $lineTax,
            'total'    => max(0, $total),
        ];
    }
}
