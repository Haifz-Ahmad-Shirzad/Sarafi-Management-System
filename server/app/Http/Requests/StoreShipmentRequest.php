<?php

namespace App\Http\Requests;

class StoreShipmentRequest extends WorkflowRequest
{
    public function rules(): array
    {
        return [
            'import_order_id' => ['required', 'integer', 'exists:import_orders,id'],
            'carrier' => ['nullable', 'string', 'max:255'],
            'tracking_number' => ['nullable', 'string', 'max:255'],
            'container_number' => ['nullable', 'string', 'max:255'],
            'origin' => ['required', 'string', 'max:255'],
            'destination' => ['required', 'string', 'max:255'],
            'shipped_at' => ['nullable', 'date'],
            'estimated_arrival_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.import_order_item_id' => ['required', 'integer', 'exists:import_order_items,id'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
        ];
    }
}