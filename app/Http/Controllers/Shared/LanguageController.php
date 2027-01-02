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

        if ($request->has('reset_context')) {
            $links = $request->session()->get('reset.links', []);
            $key = $request->validate(['reset_context' => 'required|string|max:64'])['reset_context'];
            $context = isset($links[$key]) ? decrypt($links[$key]) : null;

            return $context && $context['expires'] > time()
                ? redirect()->route('password.reset', ['token' => $context['token']])
                : redirect()->route('password.request');
        }
        if ($request->has('auth_page')) {
            $page = $request->validate(['auth_page' => 'required|in:login,register,password.request,verification.notice,account.access'])['auth_page'];

            return redirect()->route($page);
        }

        return back();
    }
}
