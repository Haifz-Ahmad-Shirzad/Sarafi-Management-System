<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveCatalogReferenceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('catalog.manage') ?? false;
    }

    public function rules(): array
    {
        $entity = $this->route('entity');
        abort_unless(in_array($entity, ['categories', 'brands', 'units'], true), 404);
        $table = $entity;
        $ignore = $this->route('record');
        $common = ['name' => ['required', 'string', 'max:255'], 'is_active' => ['nullable', 'boolean']];

        return match ($entity) {
            'categories' => $common + [
                'code' => ['required', 'string', 'max:64', Rule::unique($table, 'code')->ignore($ignore)],
                'parent_id' => ['nullable', 'integer', 'exists:categories,id', Rule::notIn(array_filter([(int) $ignore]))],
            ],
            'brands' => $common,
            'units' => $common + [
                'code' => ['required', 'string', 'max:16', Rule::unique($table, 'code')->ignore($ignore)],
                'symbol' => ['nullable', 'string', 'max:16'],
                'decimal_places' => ['required', 'integer', 'between:0,6'],
            ],
        };
    }
}
