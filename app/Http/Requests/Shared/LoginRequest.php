<?php

namespace App\Http\Requests\Shared;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    use AuthValidationMessages;

    public function rules(): array
    {
        return ['email' => 'required|email|max:255', 'password' => 'required|string'];
    }

    public function messages(): array
    {
        return $this->authValidationMessages([
            'email.required',
            'email.email',
            'email.max',
            'password.required',
            'password.string',
        ]);
    }
}
