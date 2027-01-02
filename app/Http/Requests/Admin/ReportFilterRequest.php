<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReportFilterRequest extends FormRequest
{
    protected $redirectRoute = 'admin.reports.index';

    protected function prepareForValidation(): void
    {
        $today = today();
        $this->merge([
            'type' => $this->input('type', 'production'),
            'from' => $this->input('from') ?? $today->copy()->startOfYear()->toDateString(),
            'to' => $this->input('to') ?? $today->toDateString(),
        ]);
    }

    public function rules(): array
    {
        $rules = ['type' => 'required|string|in:production,assistance,losses,membership'];
        if ($this->input('type') !== 'membership') {
            $rules['from'] = 'bail|required|date_format:Y-m-d|before_or_equal:today';
            $rules['to'] = 'bail|required|date_format:Y-m-d|after_or_equal:from|before_or_equal:today';
        }
        if ($this->input('type') !== 'assistance') {
            $town = Rule::exists('associations', 'municipality');
            if (is_string($this->input('province')) && $this->filled('province')) {
                $town->where('province', $this->input('province'));
            }
            $rules['province'] = 'bail|nullable|string|max:100|exists:associations,province';
            $rules['municipality'] = ['bail', 'nullable', 'string', 'max:100', $town];
        }

        return $rules;
    }
}
