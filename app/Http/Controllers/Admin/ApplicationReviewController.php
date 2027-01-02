<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Assistance\Enums\ApplicationStatus;
use App\Http\Requests\Admin\FilterReviewsRequest;
use App\Http\Requests\Admin\ReviewApplicationRequest;
use App\Models\AssistanceApplication;
use App\Models\AssistanceProgram;
use App\Services\AdminOverviewService;
use App\Services\ListReturn;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ApplicationReviewController
{
    public function index(FilterReviewsRequest $request)
    {
        $query = AssistanceApplication::select(['id', 'status', 'user_id', 'assistance_program_id', 'submitted_at'])->with(['user:id,name', 'program:id,name']);
        $programs = AssistanceProgram::orderBy('name')->pluck('name', 'id')->all();

        return view('admin.applications.index', $request->queue($query) + compact('programs'));
    }

    public function show(AssistanceApplication $item, AdminOverviewService $overview)
    {
        Gate::authorize('view', $item);
        $item->load(['user:id,name', 'program']);
        $group = $item->user->memberships()->where('position', 'member')->where('status', 'active')->with('association')->first()?->association;
        $history = $overview->reviewHistory('ApplicationReviewed', $item->id);

        return view('admin.applications.show', compact('item', 'group', 'history'));
    }

    public function start(Request $request, AssistanceApplication $item)
    {
        Gate::authorize('review', $item);
        DB::transaction(fn () => AssistanceApplication::lockForUpdate()->findOrFail($item->id)->startReview($request->user()));

        return to_route('admin.applications.show', ['item' => $item] + ListReturn::keep('admin.applications.index'))->with('success', __('admin.saved'));
    }

    public function decide(ReviewApplicationRequest $request, AssistanceApplication $item)
    {
        Gate::authorize('review', $item);
        DB::transaction(fn () => AssistanceApplication::lockForUpdate()->findOrFail($item->id)->decide($request->user(), ApplicationStatus::from($request->validated('decision')), $request->validated('review_note')));

        return to_route('admin.applications.show', ['item' => $item] + ListReturn::keep('admin.applications.index'))->with('success', __('admin.saved'));
    }
}
