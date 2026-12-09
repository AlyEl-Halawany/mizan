<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreShipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'recipient_name' => ['required', 'string', 'max:120'],
            'recipient_phone' => ['required', 'string', 'regex:/^(\+?20)?0?1[0125][0-9]{8}$/'],
            'recipient_phone_alt' => ['nullable', 'string', 'max:32'],
            'address_line' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:64'],
            'governorate' => ['required', 'string', 'max:64'],
            'zone_code' => ['required', 'string', 'exists:zones,code'],
            'carrier_code' => ['required', 'string', 'exists:carriers,code'],
            'weight_g' => ['required', 'integer', 'min:1', 'max:100000'],
            'cod_amount' => ['nullable', 'numeric', 'min:0', 'decimal:0,2'],
            'declared_value' => ['nullable', 'numeric', 'min:0', 'decimal:0,2'],
            'insured' => ['nullable', 'boolean'],
            'scheduled_pickup_date' => ['nullable', 'date', 'after_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'recipient_phone.regex' => 'The recipient phone must be an Egyptian mobile number.',
        ];
    }
}
