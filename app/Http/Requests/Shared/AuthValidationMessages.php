<?php

namespace App\Http\Requests\Shared;

trait AuthValidationMessages
{
    /**
     * @param  list<string>  $keys
     * @return array<string, string>
     */
    protected function authValidationMessages(array $keys): array
    {
        $messages = [];

        foreach ($keys as $key) {
            $messages[$key] = __('auth.validation.'.str_replace('.', '_', $key));
        }

        return $messages;
    }
}
