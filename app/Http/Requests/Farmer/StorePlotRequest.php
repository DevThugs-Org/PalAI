<?php

namespace App\Http\Requests\Farmer;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePlotRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->boundary)) {
            $this->merge(['boundary' => json_decode($this->boundary, true) ?? false]);
        }
    }

    public function rules(): array
    {
        return ['name' => ['required', 'string', 'max:100', Rule::unique('farm_plots')->where('farm_id', $this->route('farm')->id)], 'area_ha' => 'required|decimal:0,4|between:0.0001,99999999|regex:/^\d{1,8}(\.\d{1,4})?$/', 'boundary' => 'nullable|array:type,coordinates'];
    }
}
