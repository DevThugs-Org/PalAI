<?php

namespace App\Http\Requests\Farmer;

use Illuminate\Foundation\Http\FormRequest;

class StoreHarvestRequest extends FormRequest
{
    public function rules(): array
    {
        return ['price_per_kg' => 'required|numeric|gt:0|regex:/^\d{1,10}(\.\d{1,2})?$/', 'quantity_kg' => 'required|decimal:0,4|between:0.0001,99999999', 'harvested_on' => 'required|date_format:Y-m-d|before_or_equal:today'];
    }
}
