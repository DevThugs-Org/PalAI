<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ReviewLossRequest extends FormRequest
{
    private const PESOS = '/^(\d{1,13})(?:\.(\d{1,2}))?$/D';

    protected function prepareForValidation(): void
    {
        if ($this->input('decision') !== 'verified') {
            $this->merge(['verified_pesos' => null, 'verified_centavos' => null]);

            return;
        }
        $pesos = $this->input('verified_pesos');
        if (is_string($pesos) && preg_match(self::PESOS, trim($pesos), $m)) {
            $this->merge(['verified_centavos' => (int) $m[1] * 100 + (int) str_pad($m[2] ?? '', 2, '0')]);
        }
    }

    public function rules(): array
    {
        return [
            'decision' => 'required|in:verified,returned,rejected',
            'review_note' => 'required|string|max:2000',
            'verified_pesos' => ['nullable', 'string', 'regex:'.self::PESOS],
            'verified_centavos' => 'nullable|required_if:decision,verified|integer|min:0|max:999999999999999',
        ];
    }

    public function messages(): array
    {
        return [
            'verified_pesos.regex' => __('admin.peso_hint'),
            'verified_centavos.required_if' => __('admin.amount_required'),
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty() || $this->input('decision') !== 'verified') {
                return;
            }
            if ($this->integer('verified_centavos') > $this->route('item')->claimed_centavos && ! $this->boolean('confirm_over_claim')) {
                $validator->errors()->add('confirm_over_claim', __('admin.confirm_reason'));
            }
        }];
    }
}
