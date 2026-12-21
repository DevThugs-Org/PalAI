<?php

namespace App\Http\Middleware;

class EnsureRole
{
    public function handle($request, \Closure $next, string $role)
    {
        abort_unless($request->user()?->role?->name === $role, 403);

        return $next($request);
    }
}
