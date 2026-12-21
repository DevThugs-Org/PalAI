<?php

namespace App\Http\Controllers\Association;

use App\Services\ReportService;
use Illuminate\Http\Request;

class DashboardController
{
    public function index(Request $request, ReportService $reports)
    {
        return view('association.dashboard', ['counts' => $reports->dashboard($request->user())]);
    }
}
