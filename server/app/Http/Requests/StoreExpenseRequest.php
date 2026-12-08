<?php

namespace App\Http\Requests;

class StoreExpenseRequest extends WorkflowRequest
{
    public function rules(): array
    {
        return [
            'expense_category_id' => ['required', 'integer', 'exists:expense_categories,id'],
            'expense_date' => ['required', 'date'],
            'description' => ['required', 'string', 'max:2000'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'currency_code' => ['required', 'exists:currencies,code'],
            'exchange_rate_to_base' => ['required', 'numeric', 'gt:0'],
            'paid_amount' => ['nullable', 'numeric', 'gte:0'],
            'payment_method' => ['required_with:paid_amount', 'nullable', 'in:cash,bank_transfer,card,other'],
            'paid_at' => ['nullable', 'date'],
            'external_reference' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'payment_notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}