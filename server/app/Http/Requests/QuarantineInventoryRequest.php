<?php

namespace App\Http\Requests;

class QuarantineInventoryRequest extends WorkflowRequest
{
    public function rules(): array
    {
        return [
            'warehouse_id' => ['required', 'integer', 'exists:warehouses,id'],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'unit_cost' => $this->routeIs('business.quarantine.release')
                ? ['required', 'numeric', 'gt:0']
                : ['nullable', 'numeric', 'gte:0'],
            'reason' => ['required', 'string', 'max:2000'],
        ];
    }
}
