<?php

namespace App\Http\Requests\Farmer;

use Illuminate\Foundation\Http\FormRequest;

class StoreFarmRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->boundary)) {
            $this->merge(['boundary' => json_decode($this->boundary, true) ?? false]);
        }
    }

    public function rules(): array
    {
        return ['name' => 'required|string|max:100', 'area_ha' => 'required|decimal:0,4|between:0.0001,99999999|regex:/^\d{1,8}(\.\d{1,4})?$/', 'boundary' => 'nullable|array:type,coordinates', 'latitude' => 'required|numeric|between:-90,90', 'longitude' => 'required|numeric|between:-180,180'];
    }
}
