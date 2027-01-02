<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\MonitoringFilterRequest;
use App\Models\Association;
use App\Services\AgriculturalMonitoringService;
use Illuminate\Support\Carbon;

class MonitoringController
{
    public function index(MonitoringFilterRequest $request, AgriculturalMonitoringService $monitoring)
    {
        $filters = $request->validated();
        $from = Carbon::parse($filters['from']);
        $to = Carbon::parse($filters['to']);
        $today = today();
        $provinces = Association::distinct()->orderBy('province')->pluck('province', 'province')->all();
        $municipalities = Association::distinct()->orderBy('municipality')->pluck('municipality', 'municipality')->all();

        return view('admin.monitoring.index', compact('filters', 'from', 'to', 'today', 'provinces', 'municipalities') + [
            'current' => $monitoring->currentStatus($filters),
            'varieties' => $monitoring->activeVarieties($filters),
            'period' => $monitoring->periodSummary($filters, $from, $to),
            'rows' => $monitoring->productionRows($filters, $today->copy()->startOfYear(), $today),
            'farms' => $monitoring->farmList($filters),
        ]);
    }
}
