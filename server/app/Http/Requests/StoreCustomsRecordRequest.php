<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCustomsRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('imports.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'shipment_id' => ['required', 'integer', 'exists:shipments,id'],
            'record_number' => ['required', 'string', 'max:255', Rule::unique('customs_records')->where('shipment_id', $this->input('shipment_id'))],
            'customs_office' => ['nullable', 'string', 'max:255'],
            'submitted_at' => ['nullable', 'date'],
            'status' => ['required', Rule::in(['pending', 'held', 'cleared', 'rejected'])],
            'cleared_at' => ['nullable', 'date', 'required_if:status,cleared'],
            'duty_amount' => ['required', 'numeric', 'min:0'],
            'currency_code' => ['required', 'exists:currencies,code'],
            'exchange_rate_to_base' => ['required', 'numeric', 'gt:0'],
            'document_reference' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
