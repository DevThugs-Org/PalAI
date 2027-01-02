<?php

namespace App\Http\Requests\Shared;

class RegisterRequest extends AuthRequest
{
    public function rules(): array
    {
        return ['name' => 'required|string|max:150', 'email' => 'required|string|email|max:255', 'password' => $this->passwordRules(), 'phone' => ['nullable', 'string', 'regex:/^[+]639[0-9]{9}$/']];
    }
}
