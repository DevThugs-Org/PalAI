<?php

namespace App\Http\Requests\Farmer;

use App\Domain\Farming\Enums\ExpenseCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreExpenseRequest extends FormRequest
{
    public function rules(): array
    {
        return ['category' => ['required', Rule::enum(ExpenseCategory::class)], 'amount' => 'required|numeric|gt:0|regex:/^\d{1,10}(\.\d{1,2})?$/', 'spent_on' => 'required|date_format:Y-m-d', 'description' => 'nullable|string|max:1000'];
    }
}
