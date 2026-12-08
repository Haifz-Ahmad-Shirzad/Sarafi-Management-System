<?php

namespace App\Http\Requests;

class StoreGoodsReceiptRequest extends WorkflowRequest
{
    public function rules(): array
    {
        return [
            'shipment_id' => ['required', 'integer', 'exists:shipments,id'],
            'warehouse_id' => ['required', 'integer', 'exists:warehouses,id'],
            'received_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.shipment_item_id' => ['required', 'integer', 'exists:shipment_items,id'],
            'items.*.quantity_received' => ['required', 'numeric', 'gte:0'],
            'items.*.quantity_accepted' => ['required', 'numeric', 'gte:0'],
            'items.*.quantity_damaged' => ['nullable', 'numeric', 'gte:0'],
            'items.*.quantity_rejected' => ['nullable', 'numeric', 'gte:0'],
            'items.*.batch_number' => ['nullable', 'string', 'max:120'],
            'items.*.manufacturing_date' => ['nullable', 'date'],
            'items.*.expiry_date' => ['nullable', 'date', 'after_or_equal:items.*.manufacturing_date'],
            'items.*.rejection_reason' => ['nullable', 'string', 'max:255'],
            'items.*.notes' => ['nullable', 'string', 'max:2000'],
            'items.*.batch_notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}