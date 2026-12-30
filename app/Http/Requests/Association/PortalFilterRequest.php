<?php

namespace App\Http\Requests\Association;

use Illuminate\Foundation\Http\FormRequest;

class PortalFilterRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'q' => 'nullable|string|max:150',
            'status' => 'nullable|in:pending,active,rejected,suspended,left,draft,submitted,verified,returned',
            'member' => 'nullable|integer|min:1',
            'farm' => 'nullable|integer|min:1',
            'season' => ['nullable', 'regex:/^(wet|dry)-20\d{2}$/'],
            'season_status' => 'nullable|in:planned,active,harvested,cancelled,abandoned',
            'view' => 'nullable|in:grid,list',
            'program' => 'nullable|integer|min:1',
            'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d'.($this->filled('from') ? '|after_or_equal:from' : ''),
        ];
    }
}
