<?php

namespace App\Http\Controllers\Association;

use App\Http\Requests\Association\PortalFilterRequest;
use App\Models\Association;
use App\Models\User;
use App\Services\AssociationPortalService;
use App\Services\AuditLogService;
use App\Services\ReportService;
use Illuminate\Support\Facades\Gate;

class ReportController
{
    public function index(PortalFilterRequest $request, ReportService $reports, AssociationPortalService $portal)
    {
        $user = $request->user();
        $group = Association::findOrFail($user->officerAssociationId());
        Gate::authorize('manage', $group);
        if ($user->cannot('premium', $group)) {
            // Still a 403: only the explanation changes, no premium figure is computed.
            return response()->view('association.reports.locked', [
                'subscription' => $portal->subscription($group),
                'counts' => $portal->counts($user, $group),
            ], 403);
        }
        $filters = $request->safe()->only(['from', 'to']);

        return view('association.reports.index', [
            'rows' => $reports->totals($request->user(), $filters),
            'summary' => $portal->report($request->user(), $filters),
            'monthly' => $portal->monthly($user, $filters),
            'breakdown' => $portal->breakdown($user, $filters),
            'harvests' => $portal->harvests($user, $filters),
            'reportMap' => $portal->reportMap($user, $filters),
        ]);
    }

    public function export(PortalFilterRequest $request, ReportService $reports)
    {
        $response = $reports->export($request->user(), $request->safe()->only(['from', 'to']));
        if ($this->simulated($request->user())) {
            $response->headers->set('Content-Disposition', 'attachment; filename=palai-simulated.csv');
        }

        return $response;
    }

    /** A downloaded file leaves the labelled workspace, so its name has to carry the label. */
    private function simulated(User $user): bool
    {
        return AssociationPortalService::isPrototype(Association::findOrFail($user->officerAssociationId()));
    }

    public function summaryExport(PortalFilterRequest $request, AssociationPortalService $portal)
    {
        $filters = $request->safe()->only(['from', 'to']);
        $summary = $portal->report($request->user(), $filters);
        app(AuditLogService::class)->record('ReportExported', $request->user()->id, $request->user()->id, ['area' => 'association', 'format' => 'summary_csv'] + $filters);

        return response()->streamDownload(function () use ($summary, $filters) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['metric', 'value', 'unit', 'scope', 'from', 'to'], ',', '"', '');
            foreach ($summary as $metric => $value) {
                $financial = in_array($metric, ['revenue', 'cost', 'net'], true);
                $unit = $financial ? 'PHP' : match ($metric) {
                    'declared_area' => 'ha', 'harvest_kg' => 'kg', default => 'count',
                };
                $sensitive = $financial || $metric === 'harvest_kg';
                $scope = $sensitive ? 'active_consenting_members_record_dates' : 'current_active_membership';
                fputcsv($out, [$metric, $financial ? number_format($value, 2, '.', '') : $value, $unit, $scope, $sensitive ? ($filters['from'] ?? '') : '', $sensitive ? ($filters['to'] ?? '') : ''], ',', '"', '');
            }
            fclose($out);
        }, $this->simulated($request->user()) ? 'palai-association-summary-simulated.csv' : 'palai-association-summary.csv', ['Content-Type' => 'text/csv']);
    }
}
