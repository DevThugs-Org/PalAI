<?php

namespace App\Http\Requests\Admin;

use App\Domain\Farming\Enums\FarmStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class MonitoringFilterRequest extends FormRequest
{
    protected $redirectRoute = 'admin.monitoring.index';

    protected function prepareForValidation(): void
    {
        $today = today();
        $this->merge([
            'from' => $this->input('from') ?? $today->copy()->startOfYear()->toDateString(),
            'to' => $this->input('to') ?? $today->toDateString(),
        ]);
    }

    public function rules(): array
    {
        $town = Rule::exists('associations', 'municipality');
        if (is_string($this->input('province')) && $this->filled('province')) {
            $town->where('province', $this->input('province'));
        }

        return [
            'province' => 'bail|nullable|string|max:100|exists:associations,province',
            'municipality' => ['bail', 'nullable', 'string', 'max:100', $town],
            'unassigned' => 'nullable|boolean',
            'farm_status' => ['nullable', Rule::enum(FarmStatus::class)],
            'from' => 'bail|required|date_format:Y-m-d|before_or_equal:today',
            'to' => 'bail|required|date_format:Y-m-d|before_or_equal:today|after_or_equal:from',
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            if ($this->boolean('unassigned') && $this->anyFilled(['province', 'municipality'])) {
                $validator->errors()->add('unassigned', __('admin.location_conflict'));
            }
            if (Carbon::parse($this->input('to'))->gt(Carbon::parse($this->input('from'))->addYearsNoOverflow(5))) {
                $validator->errors()->add('to', __('admin.five_years'));
            }
        }];
    }
}
