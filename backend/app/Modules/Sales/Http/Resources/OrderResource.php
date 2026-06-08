<?php

namespace App\Modules\Sales\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id'           => $this->id,
            'number'       => $this->number,
            'status'       => $this->status,
            'type'         => $this->type,
            'channel'      => $this->channel,
            'totals'       => [
                'subtotal' => (float) $this->subtotal,
                'discount' => (float) $this->discount,
                'tax'      => (float) $this->tax,
                'tip'      => (float) $this->tip,
                'total'    => (float) $this->total,
                'currency' => $this->currency,
            ],
            'items'        => $this->whenLoaded('items'),
            'payments'     => $this->whenLoaded('payments'),
            'refunds'      => $this->whenLoaded('refunds'),
            'customer'     => $this->whenLoaded('customer'),
            'outlet_id'    => $this->outlet_id,
            'register_id'  => $this->register_id,
            'completed_at' => optional($this->completed_at)->toIso8601String(),
            'created_at'   => $this->created_at?->toIso8601String(),
            'receipt_url'  => route('api.orders.receipt', $this->id, false ?: true) ?? null,
        ];
    }
}
