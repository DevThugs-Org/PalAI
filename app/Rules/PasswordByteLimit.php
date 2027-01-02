<?php

namespace App\Rules;

use Illuminate\Contracts\Validation\ValidationRule;

class PasswordByteLimit implements ValidationRule
{
    public function validate(string $attribute, mixed $value, \Closure $fail): void
    {
        if (! is_string($value) || strlen($value) > 72 || str_contains($value, chr(0))) {
            $fail(__('auth.requirements'));
        }
    }
}
