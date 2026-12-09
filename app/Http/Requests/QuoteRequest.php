<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class QuoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'zone_code' => ['required', 'string', 'exists:zones,code'],
            'weight_g' => ['required', 'integer', 'min:1', 'max:100000'],
            'cod_amount' => ['nullable', 'numeric', 'min:0', 'decimal:0,2'],
            'declared_value' => ['nullable', 'numeric', 'min:0', 'decimal:0,2'],
            'insured' => ['nullable', 'boolean'],
        ];
    }
}
