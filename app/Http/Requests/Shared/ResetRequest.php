<?php

namespace App\Http\Requests\Shared;

use Illuminate\Foundation\Http\FormRequest;

class ResetRequest extends FormRequest
{
    public function rules(): array
    {
        return ['email' => 'required|email|max:255', 'token' => 'required|string', 'password' => 'required|string|min:10|max:72|confirmed'];
    }
}
