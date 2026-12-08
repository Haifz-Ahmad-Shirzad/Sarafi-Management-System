<?php

namespace App\Http\Requests;

class AllocateLandedCostRequest extends WorkflowRequest
{
    public function rules(): array
    {
        return [
            'items' => ['nullable', 'array'],
            'items.*.allocation_basis' => ['nullable', 'numeric', 'gte:0'],
        ];
    }
}