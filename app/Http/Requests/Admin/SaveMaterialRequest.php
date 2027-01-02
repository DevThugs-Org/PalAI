<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class SaveMaterialRequest extends FormRequest
{
    public function rules(): array
    {
        return ['title' => 'required|string|max:255', 'body' => 'required|string|max:15000', 'category' => 'required|string|max:80', 'locale' => 'required|in:en,fil,ceb', 'remove_attachment' => 'nullable|boolean', 'attachment' => 'nullable|file|mimes:pdf|max:5120'];
    }
}
