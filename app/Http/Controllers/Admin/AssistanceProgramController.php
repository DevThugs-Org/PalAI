<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\FilterReviewsRequest;
use App\Http\Requests\Admin\StoreProgramRequest;
use App\Models\AssistanceApplication;
use App\Models\AssistanceProgram;
use App\Services\AuditLogService;
use App\Services\EditVersion;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class AssistanceProgramController
{
    public function index(FilterReviewsRequest $request)
    {
        $filters = $request->validated();
        $today = today();
        $counts = AssistanceApplication::select('assistance_program_id')->groupBy('assistance_program_id')->where('status', '!=', 'draft');
        $statuses = ['submitted', 'under_review', 'approved', 'rejected', 'withdrawn'];
        foreach ($statuses as $status) {
            $counts->selectRaw('count(case when status=? then 1 end) as count_'.$status, [$status]);
        }
        $query = AssistanceProgram::leftJoinSub($counts, 'counts', 'counts.assistance_program_id', '=', 'assistance_programs.id');
        if ($request->filled('q')) {
            $query->whereRaw("name LIKE ? ESCAPE '!'", [$request->pattern()]);
        }
        $in = fn ($query, ?string $state) => match ($state) {
            'open' => $query->whereDate('opens_on', '<=', $today)->whereDate('closes_on', '>=', $today),
            'upcoming' => $query->whereDate('opens_on', '>', $today),
            'closed' => $query->whereDate('closes_on', '<', $today),
            default => $query,
        };
        // Counted with the search but without the state, so each card shows what its link lists.
        $totals = [];
        foreach (['', 'open', 'upcoming', 'closed'] as $state) {
            $totals[$state] = $in(clone $query, $state)->count();
        }
        $in($query, $filters['state'] ?? null);
        $programs = $query->latest('id')->paginate(12)->withQueryString();

        return view('admin.assistance.index', compact('programs', 'filters', 'today', 'totals'));
    }

    public function create()
    {
        return $this->edit(new AssistanceProgram);
    }

    public function edit(AssistanceProgram $program)
    {
        Gate::authorize('manage', $program);
        $hasApplications = $program->exists && AssistanceApplication::where('assistance_program_id', $program->id)->exists();

        $withdrawn = $program->exists ? AssistanceApplication::where('assistance_program_id', $program->id)->where('status', 'withdrawn')->count() : 0;

        return view('admin.assistance.form', compact('program', 'hasApplications', 'withdrawn'));
    }

    public function save(StoreProgramRequest $request, ?AssistanceProgram $program = null)
    {
        $program ??= new AssistanceProgram;
        Gate::authorize('manage', $program);
        $changed = DB::transaction(function () use ($request, $program) {
            $item = $program->exists ? AssistanceProgram::lockForUpdate()->findOrFail($program->id) : $program;
            EditVersion::check($item, EditVersion::PROGRAM, $request->input('version'));

            return app(AuditLogService::class)->persist($item->fill($request->validated()), 'Program', EditVersion::PROGRAM);
        });

        return to_route('admin.assistance.edit', $program)->with('success', __($changed ? 'admin.saved' : 'admin.unchanged'));
    }
}
