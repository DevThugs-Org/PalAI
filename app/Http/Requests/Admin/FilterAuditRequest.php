<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class FilterAuditRequest extends FormRequest
{
    protected $redirectRoute = 'admin.audit.index';

    public function rules(): array
    {
        return [
            'action' => 'nullable|string|max:100',
            'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d'.($this->filled('from') ? '|after_or_equal:from' : ''),
        ];
    }
}
