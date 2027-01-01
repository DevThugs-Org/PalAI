<?php

namespace App\Http\Requests\Shared;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    use AuthValidationMessages;

    public function rules(): array
    {
        return ['name' => 'required|string|max:150', 'email' => 'required|email|max:255|unique:users', 'password' => 'required|string|min:10|max:72|confirmed', 'phone' => 'nullable|string|max:32'];
    }

    public function messages(): array
    {
        return $this->authValidationMessages([
            'name.required',
            'name.string',
            'name.max',
            'email.required',
            'email.email',
            'email.max',
            'email.unique',
            'password.required',
            'password.string',
            'password.min',
            'password.max',
            'password.confirmed',
            'phone.string',
            'phone.max',
        ]);
    }
}
