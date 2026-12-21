<?php

namespace App\Http\Controllers\Association;

use App\Services\ReportService;
use Illuminate\Http\Request;

class ReportController
{
    public function index(Request $request, ReportService $reports)
    {
        return view('association.reports.index', ['rows' => $reports->totals($request->user())]);
    }

    public function export(Request $request, ReportService $reports)
    {
        return $reports->export($request->user());
    }
}
