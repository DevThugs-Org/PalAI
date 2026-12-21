<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ReviewLossRequest extends FormRequest
{
    public function rules(): array
    {
        return ['decision' => 'required|in:verified,returned,rejected', 'review_note' => 'required|string|max:2000', 'verified_centavos' => 'nullable|required_if:decision,verified|integer|min:0|max:999999999999999'];
    }
}
