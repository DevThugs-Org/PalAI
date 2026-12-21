<?php

namespace App\Http\Requests\Shared;

use Illuminate\Foundation\Http\FormRequest;

class ForgotRequest extends FormRequest
{
    public function rules(): array
    {
        return ['email' => 'required|email|max:255'];
    }
}
