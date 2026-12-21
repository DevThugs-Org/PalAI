<?php

namespace App\Http\Requests\Farmer;

use Illuminate\Foundation\Http\FormRequest;

class StoreSeasonRequest extends FormRequest
{
    public function rules(): array
    {
        return ['variety' => 'required|string|max:100', 'planted_on' => 'required|date_format:Y-m-d'];
    }
}
