<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class FilterAssociationsRequest extends FormRequest
{
    protected $redirectRoute = 'admin.associations.index';

    public function rules(): array
    {
        return ['q' => 'nullable|string|max:100', 'province' => 'nullable|string|max:100|exists:associations,province'];
    }
}
