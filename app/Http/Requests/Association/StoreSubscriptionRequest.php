<?php

namespace App\Http\Requests\Association;

use Illuminate\Foundation\Http\FormRequest;

class StoreSubscriptionRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        // The form takes pesos; storage stays in integer centavos. Convert as text to avoid float rounding.
        if (is_string($this->price_pesos) && preg_match('/^(\d{1,10})(?:\.(\d{1,2}))?$/', trim($this->price_pesos), $match)) {
            $this->merge(['price_centavos' => (int) $match[1] * 100 + (int) str_pad($match[2] ?? '', 2, '0')]);
        }
    }

    public function rules(): array
    {
        return ['plan' => 'required|string|max:100', 'payment_reference' => 'required|string|max:150|unique:subscriptions', 'price_pesos' => 'nullable|decimal:0,2|min:0.01|max:9999999999', 'price_centavos' => 'required|integer|min:1|max:999999999999', 'starts_on' => 'required|date_format:Y-m-d', 'ends_on' => 'required|date_format:Y-m-d|after_or_equal:starts_on|after_or_equal:today'];
    }
}
