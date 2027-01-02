<?php

namespace App\Http\Requests\Shared;

class LoginRequest extends AuthRequest
{
    public function rules(): array
    {
        return ['email' => 'required|string|email|max:255', 'remember' => 'sometimes|boolean', 'password' => 'required|string'];
    }
}
