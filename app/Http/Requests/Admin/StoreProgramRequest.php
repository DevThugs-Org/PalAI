<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreProgramRequest extends FormRequest
{
    public function rules(): array
    {
        return ['name' => 'required|string|max:255', 'description' => 'required|string|max:10000', 'eligibility' => 'required|string|max:10000', 'opens_on' => 'required|date_format:Y-m-d', 'closes_on' => 'required|date_format:Y-m-d|after_or_equal:opens_on'];
    }
}
