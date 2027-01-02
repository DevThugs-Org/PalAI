<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class EditVersion
{
    const FARMER = ['name', 'phone'];

    const PROGRAM = ['name', 'description', 'eligibility', 'opens_on', 'closes_on'];

    const MATERIAL = ['title', 'category', 'body', 'locale', 'file_path'];

    const ASSOCIATION = ['name', 'municipality', 'province', 'contact', 'address', 'latitude', 'longitude'];

    public static function of(Model $item, array $fields): string
    {
        return hash('sha256', serialize(array_map(fn ($field) => $item->getRawOriginal($field), $fields)));
    }

    public static function check(Model $item, array $fields, mixed $sent): void
    {
        if ($sent !== null && (! is_string($sent) || ! hash_equals(self::of($item, $fields), $sent))) {
            throw ValidationException::withMessages(['version' => __('admin.stale')]);
        }
    }
}
