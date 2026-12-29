<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSettingRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Normalize user input before validation.
     */
    protected function prepareForValidation(): void
    {
        $normalized = [];

        foreach (['pharmacy_name', 'currency_symbol'] as $field) {
            $value = $this->input($field);

            if (is_string($value)) {
                $normalized[$field] = trim($value);
            }
        }

        $currencyCode = $this->input('currency_code');

        if (is_string($currencyCode)) {
            $normalized['currency_code'] = strtoupper(trim($currencyCode));
        }

        $this->merge($normalized);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $currencyCode = $this->input('currency_code');
        $expectedSymbol = is_string($currencyCode) ? config('currencies.'.$currencyCode.'.symbol') : null;

        return [
            'pharmacy_name' => ['required', 'string', 'max:150'],
            'pharmacy_logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_logo' => ['nullable', 'boolean'],
            'currency_code' => [
                'required',
                'string',
                'size:3',
                Rule::in(array_keys(config('currencies'))),
            ],
            'currency_symbol' => array_filter([
                'required',
                'string',
                'max:10',
                is_string($expectedSymbol) ? Rule::in([$expectedSymbol]) : null,
            ]),
        ];
    }
}
