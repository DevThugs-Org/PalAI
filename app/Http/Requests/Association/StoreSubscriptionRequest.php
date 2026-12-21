<?php

namespace App\Http\Requests\Association;

use Illuminate\Foundation\Http\FormRequest;

class StoreSubscriptionRequest extends FormRequest
{
    public function rules(): array
    {
        return ['plan' => 'required|string|max:100', 'payment_reference' => 'required|string|max:150|unique:subscriptions', 'price_centavos' => 'required|integer|min:1|max:999999999999', 'starts_on' => 'required|date_format:Y-m-d', 'ends_on' => 'required|date_format:Y-m-d|after_or_equal:starts_on|after_or_equal:today'];
    }
}
