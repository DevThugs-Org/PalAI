<?php

namespace App\Http\Requests\Admin;

use App\Domain\Knowledge\Enums\MaterialStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FilterMaterialsRequest extends FormRequest
{
    protected $redirectRoute = 'admin.materials.index';

    public function rules(): array
    {
        return [
            'q' => 'nullable|string|max:100',
            'category' => 'nullable|string|max:80',
            'locale' => 'nullable|in:en,fil,ceb',
            'status' => ['nullable', Rule::enum(MaterialStatus::class)],
        ];
    }
}
