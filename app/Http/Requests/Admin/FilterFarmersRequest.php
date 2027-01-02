<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class FilterFarmersRequest extends FormRequest
{
    protected $redirectRoute = 'admin.farmers.index';

    public function rules(): array
    {
        return ['q' => 'nullable|string|max:100', 'association' => 'nullable|integer|exists:associations,id', 'status' => 'nullable|in:pending,active,suspended,rejected,left,unassigned'];
    }
}
