<?php

namespace App\Http\Requests\Shared;

class ForgotRequest extends AuthRequest
{
    public function rules(): array
    {
        return ['email' => 'required|string|email|max:255'];
    }
}
