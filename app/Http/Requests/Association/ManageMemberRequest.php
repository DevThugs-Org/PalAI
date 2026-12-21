<?php

namespace App\Http\Requests\Association;

use Illuminate\Foundation\Http\FormRequest;

class ManageMemberRequest extends FormRequest
{
    public function rules(): array
    {
        return ['status' => 'required|in:active,rejected,suspended'];
    }
}
