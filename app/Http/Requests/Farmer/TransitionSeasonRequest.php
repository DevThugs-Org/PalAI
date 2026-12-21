<?php

namespace App\Http\Requests\Farmer;

use App\Domain\Farming\Enums\SeasonStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TransitionSeasonRequest extends FormRequest
{
    public function rules(): array
    {
        return ['status' => ['required', Rule::enum(SeasonStatus::class)], 'ended_on' => 'required_unless:status,active|nullable|date_format:Y-m-d'];
    }
}
