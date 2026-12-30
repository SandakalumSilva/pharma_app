<?php

namespace App\Http\Requests;

use App\Models\Product;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProductRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('products.edit') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $normalized = [];

        foreach (['category_id', 'unit_id'] as $field) {
            $value = $this->input($field);

            if ($value === '' || $value === 'null') {
                $normalized[$field] = null;
            } elseif (is_numeric($value)) {
                $normalized[$field] = (int) $value;
            }
        }

        foreach (['name', 'generic_name', 'brand_name', 'sku'] as $field) {
            $value = $this->input($field);

            if (is_string($value)) {
                $value = trim($value);
                $normalized[$field] = $value === '' ? null : $value;
            }
        }

        foreach (['prescription_required', 'is_active'] as $field) {
            if ($this->has($field)) {
                $normalized[$field] = $this->boolean($field);
            }
        }

        if ($this->has('reorder_level') && $this->input('reorder_level') === '') {
            $normalized['reorder_level'] = 0;
        }

        if ($normalized !== []) {
            $this->merge($normalized);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Product|null $product */
        $product = $this->route('product');

        return [
            'category_id' => [
                'nullable',
                'integer',
                Rule::exists('categories', 'id')->where(function ($query) use ($product): void {
                    $query->where('is_active', true);

                    if ($product !== null) {
                        $query->orWhere('id', $product->category_id);
                    }
                }),
            ],
            'unit_id' => [
                'nullable',
                'integer',
                Rule::exists('units', 'id')->where(function ($query) use ($product): void {
                    $query->where('is_active', true);

                    if ($product !== null) {
                        $query->orWhere('id', $product->unit_id);
                    }
                }),
            ],
            'name' => ['required', 'string', 'max:200'],
            'generic_name' => ['nullable', 'string', 'max:200'],
            'brand_name' => ['nullable', 'string', 'max:150'],
            'sku' => ['required', 'string', 'max:60', Rule::unique('products', 'sku')->ignore($product?->id)],
            'prescription_required' => ['sometimes', 'boolean'],
            'reorder_level' => ['sometimes', 'numeric', 'min:0', 'max:99999999999.999'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
