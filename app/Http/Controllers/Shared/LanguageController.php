<?php

namespace App\Http\Controllers\Shared;

use App\Domain\Identity\Enums\Locale;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LanguageController
{
    public function __invoke(Request $request)
    {
        $data = $request->validate(['locale' => ['required', Rule::enum(Locale::class)]]);
        $request->session()->put($data);
        $request->user()?->update($data);

        return back();
    }
}
