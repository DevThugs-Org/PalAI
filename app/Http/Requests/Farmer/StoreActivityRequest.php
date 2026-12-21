<?php

namespace App\Http\Requests\Farmer;

use App\Domain\Farming\Enums\ActivityType;
use App\Domain\Farming\Enums\GrowthStage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreActivityRequest extends FormRequest
{
    public function rules(): array
    {
        return ['type' => ['required', Rule::enum(ActivityType::class)], 'growth_stage' => ['required', Rule::enum(GrowthStage::class)], 'performed_at' => 'required|date', 'notes' => 'required|string|max:3000', 'input' => 'sometimes|array:name,category,quantity,unit', 'input.name' => 'required_with:input.category,input.quantity,input.unit|nullable|string|max:100', 'input.category' => 'required_with:input.name|nullable|string|max:100', 'input.quantity' => 'required_with:input.name|nullable|decimal:0,4|between:0.0001,99999999', 'input.unit' => 'required_with:input.name|nullable|string|max:30'];
    }
}
