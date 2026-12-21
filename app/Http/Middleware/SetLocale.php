<?php

namespace App\Http\Middleware;

class SetLocale
{
    public function handle($request, \Closure $next)
    {
        app()->setLocale($request->user()?->locale ?? $request->session()->get('locale', 'en'));

        return $next($request);
    }
}
