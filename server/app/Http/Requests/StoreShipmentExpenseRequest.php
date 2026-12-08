<?php

namespace App\Http\Requests;

class StoreShipmentExpenseRequest extends WorkflowRequest
{
    public function rules(): array
    {
        return [
            'shipment_id' => ['required', 'integer', 'exists:shipments,id'],
            'expense_type' => ['required', 'in:freight,insurance,customs,handling,transport,other'],
            'description' => ['required', 'string', 'max:255'],
            'provider_supplier_id' => ['nullable', 'integer', 'exists:suppliers,id'],
            'invoice_reference' => ['nullable', 'string', 'max:255'],
            'currency_code' => ['required', 'exists:currencies,code'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'exchange_rate_to_base' => ['required', 'numeric', 'gt:0'],
            'capitalizable' => ['nullable', 'boolean'],
            'allocation_method' => ['required', 'in:value,quantity,weight,manual'],
        ];
    }
}
