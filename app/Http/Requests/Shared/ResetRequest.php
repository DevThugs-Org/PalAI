<?php

namespace App\Http\Requests\Shared;

use Illuminate\Foundation\Http\FormRequest;

class ResetRequest extends FormRequest
{
    use AuthValidationMessages;

    public function rules(): array
    {
        return ['email' => 'required|email|max:255', 'token' => 'required|string', 'password' => 'required|string|min:10|max:72|confirmed'];
    }

    public function messages(): array
    {
        return $this->authValidationMessages([
            'email.required',
            'email.email',
            'email.max',
            'token.required',
            'token.string',
            'password.required',
            'password.string',
            'password.min',
            'password.max',
            'password.confirmed',
        ]);
    }
}
