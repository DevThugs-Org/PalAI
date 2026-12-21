<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ReviewApplicationRequest extends FormRequest
{
    public function rules(): array
    {
        return ['decision' => 'required|in:approved,rejected', 'review_note' => 'required|string|max:2000'];
    }
}
