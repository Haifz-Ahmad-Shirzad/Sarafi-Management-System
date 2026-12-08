<?php

namespace App\Http\Requests;

class StoreStockAdjustmentRequest extends WorkflowRequest
{
    public function rules(): array
    {
        return [
            'warehouse_id' => ['required', 'integer', 'exists:warehouses,id'],
            'reason' => ['required', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_batch_id' => ['required', 'integer', 'exists:product_batches,id', 'distinct'],
            'items.*.quantity_delta' => ['required', 'numeric', 'not_in:0', 'between:-999999999999,999999999999'],
            'items.*.unit_cost' => ['nullable', 'numeric', 'gte:0'],
            'items.*.notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
