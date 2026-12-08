<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveProductConversionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $product = $this->route('product');

        return $this->user()?->can('update', $product) ?? false;
    }

    public function rules(): array
    {
        $product = $this->route('product');
        $conversion = $this->route('conversion');

        return [
            'unit_id' => [
                'required', 'integer', 'exists:units,id', Rule::notIn([$product->base_unit_id]),
                Rule::unique('product_unit_conversions', 'unit_id')->where('product_id', $product->id)->ignore($conversion),
            ],
            'conversion_factor' => ['required', 'numeric', 'gt:0'],
            'purchase_enabled' => ['nullable', 'boolean'],
            'sale_enabled' => ['nullable', 'boolean'],
        ];
    }
}
