<?php

namespace App\Http\Requests\Farmer;

use App\Domain\Assistance\Enums\LossCause;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveLossRequest extends FormRequest
{
    public function rules(): array
    {
        return ['crop_season_id' => 'required|integer|exists:crop_seasons,id', 'cause' => ['required', Rule::enum(LossCause::class)], 'occurred_on' => 'required|date_format:Y-m-d|before_or_equal:today', 'claimed_centavos' => 'required|integer|min:1|max:999999999999999', 'evidence' => [$this->route('report') ? 'nullable' : 'required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:max_width=6000,max_height=6000']];
    }
}
