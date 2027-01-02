<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Assistance\Enums\LossReportStatus;
use App\Http\Requests\Admin\FilterReviewsRequest;
use App\Http\Requests\Admin\ReviewLossRequest;
use App\Models\IncomeLossReport;
use App\Services\AdminOverviewService;
use App\Services\ListReturn;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class IncomeLossReviewController
{
    public function index(FilterReviewsRequest $request)
    {
        $query = IncomeLossReport::select(['id', 'status', 'user_id', 'cause', 'updated_at', 'occurred_on'])->with('user:id,name');

        return view('admin.income-loss.index', $request->queue($query));
    }

    public function show(IncomeLossReport $item, AdminOverviewService $overview)
    {
        Gate::authorize('view', $item);
        $item->load(['user:id,name', 'season.farmPlot.farm:id,name,status']);
        $group = $item->user->memberships()->where('position', 'member')->where('status', 'active')->with('association')->first()?->association;
        $history = $overview->reviewHistory('LossReportReviewed', $item->id);

        return view('admin.income-loss.show', compact('item', 'group', 'history'));
    }

    public function start(Request $request, IncomeLossReport $item)
    {
        Gate::authorize('review', $item);
        DB::transaction(fn () => IncomeLossReport::lockForUpdate()->findOrFail($item->id)->startReview($request->user()));

        return to_route('admin.income-loss.show', ['item' => $item] + ListReturn::keep('admin.income-loss.index'))->with('success', __('admin.saved'));
    }

    public function decide(ReviewLossRequest $request, IncomeLossReport $item)
    {
        Gate::authorize('review', $item);
        DB::transaction(fn () => IncomeLossReport::lockForUpdate()->findOrFail($item->id)->decide($request->user(), LossReportStatus::from($request->validated('decision')), $request->validated('review_note'), $request->validated('verified_centavos')));

        return to_route('admin.income-loss.show', ['item' => $item] + ListReturn::keep('admin.income-loss.index'))->with('success', __('admin.saved'));
    }
}
