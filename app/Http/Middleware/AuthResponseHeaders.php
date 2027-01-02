<?php

namespace App\Http\Middleware;

class AuthResponseHeaders
{
    public function handle($request, \Closure $next)
    {
        if ($request->isMethod('GET') && ! $request->user() && $request->routeIs('farmer.dashboard', 'farmer.profile.index', 'admin.dashboard', 'admin.farmers.index', 'association.dashboard', 'association.members.index', 'notifications.index')) {
            $request->session()->put('workspace.next', ['route' => $request->route()->getName(), 'expires' => time() + 600]);
        }
        $response = $next($request);
        $response->headers->set('Cache-Control', 'private, no-store');
        if ($request->routeIs('password.*', 'verification.*')) {
            $response->headers->set('Referrer-Policy', 'no-referrer');
        }

        return $response;
    }
}
