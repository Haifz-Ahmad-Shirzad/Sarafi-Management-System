<?php

namespace App\Http\Requests;

class StorePaymentRequest extends WorkflowRequest
{
    public function rules(): array
    {
        $party = $this->routeIs('business.payments.supplier.store') ? 'supplier_id' : 'customer_id';

        return [
            $party => ['required', 'integer', 'exists:'.($party === 'supplier_id' ? 'suppliers' : 'customers').',id'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'currency_code' => ['required', 'exists:currencies,code'],
            'exchange_rate_to_base' => ['required', 'numeric', 'gt:0'],
            'payment_method' => ['required', 'in:cash,bank_transfer,card,other'],
            'paid_at' => ['nullable', 'date'],
            'external_reference' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'allocations' => ['nullable', 'array'],
            'allocations.*.invoice_id' => ['nullable', 'integer'],
            'allocations.*.amount' => ['nullable', 'numeric', 'gt:0'],
        ];
    }
}