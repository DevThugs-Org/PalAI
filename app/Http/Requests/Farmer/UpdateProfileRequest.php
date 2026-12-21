<?php

namespace App\Http\Requests\Farmer;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    public function rules(): array
    {
        return ['name' => 'required|string|max:150', 'phone' => 'nullable|string|max:32'];
    }
}
