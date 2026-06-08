<?php

namespace App\Modules\Sales\Services;

use Illuminate\Support\Facades\DB;

class OrderNumberGenerator
{
    /**
     * Returns the next per-outlet order number, formatted as `{TENANT}-{NNNNNN}`.
     * Uses `SELECT ... FOR UPDATE` on outlets.next_order_number so concurrent
     * cashiers never collide.
     */
    public function next(int $outletId): string
    {
        return DB::connection('tenant')->transaction(function () use ($outletId) {
            $row = DB::connection('tenant')->table('outlets')
                ->where('id', $outletId)
                ->lockForUpdate()
                ->first(['next_order_number']);

            DB::connection('tenant')->table('outlets')
                ->where('id', $outletId)
                ->update(['next_order_number' => $row->next_order_number + 1]);

            $prefix = strtoupper(substr(tenant()?->subdomain ?? 'POS', 0, 6));
            return sprintf('%s-%06d', $prefix, $row->next_order_number);
        });
    }
}
