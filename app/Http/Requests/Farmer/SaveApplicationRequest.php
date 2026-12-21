<?php

namespace App\Http\Requests\Farmer;

use Illuminate\Foundation\Http\FormRequest;

class SaveApplicationRequest extends FormRequest
{
    public function rules(): array
    {
        return ['statement' => 'required|string|max:4000'];
    }
}
