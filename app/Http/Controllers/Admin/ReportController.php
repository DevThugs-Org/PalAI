<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\ReportFilterRequest;
use App\Models\Association;
use App\Services\AdminReportService;

class ReportController
{
    public function index(ReportFilterRequest $request, AdminReportService $reports)
    {
        $report = $reports->generate($request->validated());
        $locations = $report['type'] !== 'assistance';

        return view('admin.reports.index', [
            'report' => $report,
            'provinces' => $locations ? Association::distinct()->orderBy('province')->pluck('province', 'province')->all() : [],
            'municipalities' => $locations ? Association::distinct()->orderBy('municipality')->pluck('municipality', 'municipality')->all() : [],
        ]);
    }

    public function export(ReportFilterRequest $request, AdminReportService $reports)
    {
        return $reports->export($reports->generate($request->validated()), $request->user()->id);
    }
}
