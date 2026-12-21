<?php

namespace App\Http\Controllers\Admin;

use App\Services\ReportService;
use Illuminate\Http\Request;

class DashboardController
{
    public function index(Request $request, ReportService $reports)
    {
        return view('admin.dashboard', ['counts' => $reports->dashboard($request->user())]);
    }
}
