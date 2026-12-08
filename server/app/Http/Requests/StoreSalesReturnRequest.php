<?php

namespace App\Http\Requests;

class StoreSalesReturnRequest extends WorkflowRequest
{
    public function rules(): array
    {
        return [
            'sale_id' => ['required', 'integer', 'exists:sales,id'],
            'return_date' => ['required', 'date'],
            'reason' => ['required', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.sale_item_id' => ['required', 'integer', 'exists:sale_items,id'],
            'items.*.product_batch_id' => ['required', 'integer', 'exists:product_batches,id'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
            'items.*.restockable' => ['nullable', 'boolean'],
            'items.*.notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
