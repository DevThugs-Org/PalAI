<?php

namespace App\Http\Middleware;

use App\Models\Association;
use App\Models\Farm;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;

class EnsureAssociationOfficer
{
    public function handle(Request $request, Closure $next)
    {
        $group = Association::find($request->user()->officerAssociationId());
        abort_unless($group && $request->user()->can('manage', $group), 403);
        View::share('portalAssociation', $group);
        View::share('portalQueue', [
            'members' => $group->members()->where('position', 'member')->where('status', 'pending')->count(),
            'farms' => Farm::visibleTo($request->user())->where('status', 'submitted')->count(),
        ]);

        $response = $next($request);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}
