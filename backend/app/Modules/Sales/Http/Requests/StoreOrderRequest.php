<?php

namespace App\Modules\Sales\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'outlet_id'              => ['required', 'integer', 'exists:tenant.outlets,id'],
            'register_id'            => ['nullable', 'integer', 'exists:tenant.registers,id'],
            'session_id'             => ['nullable', 'integer', 'exists:tenant.pos_sessions,id'],
            'customer_id'            => ['nullable', 'integer', 'exists:tenant.customers,id'],
            'table_id'               => ['nullable', 'integer'],
            'type'                   => ['nullable', 'in:pos,qr,online,table'],
            'channel'                => ['nullable', 'string', 'max:32'],
            'currency'               => ['nullable', 'string', 'size:3'],
            'tip'                    => ['nullable', 'numeric', 'min:0'],
            'notes'                  => ['nullable', 'string', 'max:2000'],

            'items'                  => ['required', 'array', 'min:1'],
            'items.*.variant_id'     => ['required', 'integer', 'exists:tenant.product_variants,id'],
            'items.*.qty'            => ['required', 'numeric', 'min:0.0001'],
            'items.*.unit_price'     => ['nullable', 'numeric', 'min:0'],
            'items.*.discount'       => ['nullable', 'numeric', 'min:0'],
            'items.*.modifiers'      => ['nullable', 'array'],

            'discounts'              => ['nullable', 'array'],
            'discounts.*.type'       => ['required_with:discounts.*', 'in:percent,fixed'],
            'discounts.*.value'      => ['required_with:discounts.*', 'numeric', 'min:0'],
            'discounts.*.reason'     => ['nullable', 'string', 'max:120'],

            'payments'               => ['nullable', 'array'],
            'payments.*.method'      => ['required_with:payments.*', 'in:cash,card,upi,wallet,giftcard'],
            'payments.*.amount'      => ['required_with:payments.*', 'numeric', 'min:0'],
            'payments.*.gateway'     => ['nullable', 'string', 'max:32'],
            'payments.*.gateway_ref' => ['nullable', 'string', 'max:255'],
        ];
    }
}
