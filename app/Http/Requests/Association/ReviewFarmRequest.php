<?php

namespace App\Http\Requests\Association;

use Illuminate\Foundation\Http\FormRequest;

class ReviewFarmRequest extends FormRequest
{
    public function rules(): array
    {
        return ['snapshot' => 'required|string|size:64', 'status' => 'required|in:verified,returned', 'review_note' => 'required_if:status,returned|nullable|string|max:1000'];
    }
}
