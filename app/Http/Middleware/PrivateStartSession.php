<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;

class PrivateStartSession extends StartSession
{
    protected function storeCurrentUrl(Request $request, $session)
    {
        if (! $request->routeIs('password.reset', 'verification.verify')) {
            parent::storeCurrentUrl($request, $session);
        }
    }
}
