<?php

namespace App\Http\Requests\Shared;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\ViewErrorBag;

class ResetRequest extends AuthRequest
{
    public function rules(): array
    {
        return ['email' => 'required|string|email|max:255', 'token' => 'required|string|max:255', 'password' => $this->passwordRules()];
    }

    protected function failedValidation(Validator $validator)
    {
        if ($this->expectsJson()) {
            parent::failedValidation($validator);
        }
        throw new HttpResponseException(response()->view('auth.reset', [
            'token' => is_string($this->token) ? $this->token : '',
            'email' => is_string($this->email) ? $this->email : '',
            'errors' => (new ViewErrorBag)->put('default', $validator->errors()),
        ], 422, ['Cache-Control' => 'private, no-store', 'Referrer-Policy' => 'no-referrer']));
    }
}
