<?php

namespace App\Http\Requests\Shared;

use Illuminate\Foundation\Http\FormRequest;

class ForgotRequest extends FormRequest
{
    use AuthValidationMessages;

    public function rules(): array
    {
        return ['email' => 'required|email|max:255'];
    }

    public function messages(): array
    {
        return $this->authValidationMessages([
            'email.required',
            'email.email',
            'email.max',
        ]);
    }
}
