<?php

namespace App\Http\Middleware;

use App\Services\AccessDestination;

class EnsureAccountReady
{
    public function handle($request, \Closure $next)
    {
        $route = AccessDestination::route($request->user());
        if (in_array($route, ['verification.notice', 'account.access'])) {
            abort_unless($request->isMethod('GET') && ! $request->expectsJson(), 403);

            return redirect()->route($route);
        }

        return $next($request);
    }
}
