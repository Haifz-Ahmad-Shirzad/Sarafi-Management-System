<?php

namespace App\Http\Requests;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        $product = $this->route('product');

        return $product instanceof Product
            ? $this->user()?->can('update', $product) === true
            : $this->user()?->can('create', Product::class) === true;
    }

    protected function prepareForValidation(): void
    {
        $product = $this->route('product');

        $this->merge([
            'expiry_tracked' => $this->boolean('expiry_tracked'),
            'is_active' => $this->has('is_active') ? $this->boolean('is_active') : ($product instanceof Product ? $product->is_active : true),
        ]);
    }

    public function rules(): array
    {
        $product = $this->route('product');

        return [
            'sku' => ['required', 'string', 'max:80', Rule::unique('products', 'sku')->ignore($product instanceof Product ? $product->id : null)],
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'brand_id' => ['nullable', 'integer', 'exists:brands,id'],
            'base_unit_id' => ['required', 'integer', 'exists:units,id'],
            'description' => ['nullable', 'string', 'max:10000'],
            'expiry_tracked' => ['sometimes', 'boolean'],
            'reorder_level' => ['required', 'numeric', 'min:0', 'max:999999999999999'],
            'default_purchase_cost' => ['required', 'numeric', 'min:0', 'max:999999999999999'],
            'default_sale_price' => ['required', 'numeric', 'min:0', 'max:999999999999999'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
