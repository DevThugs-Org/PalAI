<?php

namespace App\Http\Controllers\Association;

use App\Services\AssociationPortalService;
use Illuminate\Http\Request;

class DashboardController
{
    public function index(Request $request, AssociationPortalService $reports)
    {
        return view('association.dashboard', $reports->dashboard($request->user()));
    }
}
