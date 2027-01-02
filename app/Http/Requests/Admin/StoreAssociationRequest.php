<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreAssociationRequest extends FormRequest
{
    public function rules(): array
    {
        return ['name' => 'required|string|max:150', 'municipality' => 'required|string|max:150', 'province' => 'required|string|max:150', 'contact' => 'nullable|string|max:255', 'address' => 'nullable|string|max:255',
            'latitude' => 'nullable|required_with:longitude|numeric|decimal:0,7|between:-90,90', 'longitude' => 'nullable|required_with:latitude|numeric|decimal:0,7|between:-180,180'];
    }
}
