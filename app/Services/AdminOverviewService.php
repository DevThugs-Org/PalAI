<?php

namespace App\Services;

use App\Models\AssistanceApplication;
use App\Models\AuditLog;
use App\Models\IncomeLossReport;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AdminOverviewService
{
    public function __construct(private AgriculturalMonitoringService $monitoring) {}

    private function queue(string $table): array
    {
        $counts = DB::table($table)->whereIn('status', ['submitted', 'under_review'])
            ->groupBy('status')->selectRaw('status, count(*) as total')->pluck('total', 'status');

        return ['submitted' => $counts->get('submitted', 0), 'under_review' => $counts->get('under_review', 0)];
    }

    public function reviewCounts(): array
    {
        // Tabs and sidebar share one result per request.
        $attributes = request()->attributes;
        if (! $attributes->has('admin.review_counts')) {
            $attributes->set('admin.review_counts', ['applications' => array_sum($this->queue('assistance_applications')), 'income-loss' => array_sum($this->queue('income_loss_reports'))]);
        }

        return $attributes->get('admin.review_counts');
    }

    public function reviewHistory(string $action, int $id)
    {
        return AuditLog::leftJoin('users', 'users.id', '=', 'audit_logs.actor_id')
            ->where('action', $action)->where('subject_id', $id)->orderBy('audit_logs.id')
            ->get(['users.name', 'audit_logs.context', 'audit_logs.created_at']);
    }

    /** Latest finished reviews with the program or loss cause of each case. */
    private function decisions()
    {
        $logs = AuditLog::whereIn('action', ['ApplicationReviewed', 'LossReportReviewed'])
            ->whereIn('context->state', ['approved', 'rejected', 'verified', 'returned'])
            ->latest()->latest('id')->limit(6)->get(['subject_id', 'action', 'context', 'created_at']);
        $ids = fn ($action) => $logs->where('action', $action)->pluck('subject_id');
        $programs = AssistanceApplication::join('assistance_programs as p', 'p.id', '=', 'assistance_applications.assistance_program_id')
            ->whereIn('assistance_applications.id', $ids('ApplicationReviewed'))->pluck('p.name', 'assistance_applications.id');
        $causes = IncomeLossReport::whereIn('id', $ids('LossReportReviewed'))->toBase()->pluck('cause', 'id');

        return $logs->each(fn ($log) => $log->setAttribute('detail', $log->action === 'ApplicationReviewed'
            ? $programs->get($log->subject_id)
            : ($causes->has($log->subject_id) ? __('assistance.causes.'.$causes[$log->subject_id]) : null)));
    }

    private function largestAssociations(): array
    {
        return DB::table('association_members as m')->join('associations as a', 'a.id', '=', 'm.association_id')
            ->where('m.status', 'active')->where('m.position', 'member')->groupBy('a.id', 'a.name')
            ->selectRaw('a.id, a.name, count(*) as total')->orderByDesc('total')->orderBy('a.name')->limit(5)->get()->all();
    }

    public function summary(): array
    {
        $today = today();
        $from = $today->copy()->startOfMonth()->subMonths(11);

        return [
            'today' => $today,
            'queues' => ['applications' => $this->queue('assistance_applications'), 'income-loss' => $this->queue('income_loss_reports')],
            'oldest' => AssistanceApplication::whereStatus('submitted')->whereNotNull('submitted_at')
                ->orderBy('submitted_at')->orderBy('id')->first(['id', 'submitted_at']),
            'farmers' => User::whereHas('role', fn ($q) => $q->whereName('farmer'))->count(),
            'members' => DB::table('association_members')->where('status', 'active')->where('position', 'member')->distinct()->count('user_id'),
            'associations' => DB::table('associations')->count(),
            'programs' => DB::table('assistance_programs')->whereDate('opens_on', '<=', $today)->whereDate('closes_on', '>=', $today)->count(),
            'materials' => DB::table('info_materials')->where('status', 'published')->count(),
            'current' => $this->monitoring->currentStatus([]),
            'harvest' => $this->monitoring->harvestByMonth([], $from, $today),
            'losses' => $this->monitoring->lossesByCause([], $from, $today),
            'decisions' => $this->decisions(),
            'largest' => $this->largestAssociations(),
        ];
    }
}
