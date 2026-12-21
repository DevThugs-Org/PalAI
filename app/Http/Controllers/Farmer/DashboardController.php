<?php

namespace App\Http\Controllers\Farmer;

use App\Services\ReportService;
use Illuminate\Http\Request;

class DashboardController
{
    public function index(Request $request, ReportService $reports)
    {
        return view('farmer.dashboard', ['counts' => $reports->dashboard($request->user())]);
    }
}
