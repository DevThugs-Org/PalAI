<?php

namespace App\Http\Requests\Farmer;

use App\Domain\Farming\Enums\GrowthStage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ImportJournalRequest extends FormRequest
{
    public function rules(): array
    {
        return ['entries' => 'required|array|list|max:500', 'entries.*' => 'array:field,note,time,stage,season_id', 'entries.*.field' => 'required|string|max:80', 'entries.*.note' => 'required|string|max:1000', 'entries.*.time' => 'required|integer|between:0,253402214399999', 'entries.*.stage' => ['required', Rule::enum(GrowthStage::class)], 'entries.*.season_id' => 'required|integer'];
    }
}
