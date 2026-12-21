<?php

namespace App\Http\Requests\Farmer;

use Illuminate\Foundation\Http\FormRequest;

class StoreDiseaseAssessmentRequest extends FormRequest
{
    public function rules(): array
    {
        return ['crop_season_id' => 'required|integer', 'image' => 'required|file|max:5120|mimes:jpg,jpeg,png,webp|dimensions:max_width=4096,max_height=4096'];
    }
}
