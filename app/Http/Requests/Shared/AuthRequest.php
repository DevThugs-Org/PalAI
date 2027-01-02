<?php

namespace App\Http\Requests\Shared;

use App\Rules\PasswordByteLimit;
use Illuminate\Foundation\Http\FormRequest;

abstract class AuthRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->email)) {
            $this->merge(['email' => mb_strtolower(trim($this->email))]);
        }
        if ($this instanceof RegisterRequest && is_string($this->phone)) {
            $phone = preg_replace('/[ ()-]/', '', $this->phone);
            $this->merge(['phone' => preg_replace('/^09/', '+639', $phone)]);
        }
    }

    public function messages(): array
    {
        return [
            'phone.regex' => __('auth.mobile_format'),
            'password.min' => __('auth.requirements'),
            'password.confirmed' => __('auth.mismatch'),
            'remember.boolean' => __('auth.invalid_field'),
            'string' => __('auth.invalid_field'),
            'max' => __('auth.invalid_field'),
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => __('common.name'),
            'email' => __('auth.email'),
            'phone' => __('common.phone'),
            'password' => __('auth.password'),
        ];
    }

    protected function passwordRules(): array
    {
        return ['bail', 'required', 'string', 'min:15', new PasswordByteLimit, 'confirmed'];
    }
}
