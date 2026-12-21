<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Assistance\Enums\LossReportStatus;
use App\Http\Requests\Admin\ReviewLossRequest;
use App\Models\IncomeLossReport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class IncomeLossReviewController
{
    public function index()
    {
        return view('admin.income-loss.index', ['items' => IncomeLossReport::with(['user', 'season.farmPlot.farm'])->where('status', '!=', 'draft')->latest('updated_at')->paginate(15)]);
    }

    public function start(Request $request, IncomeLossReport $item)
    {
        Gate::authorize('review', $item);
        DB::transaction(fn () => IncomeLossReport::lockForUpdate()->findOrFail($item->id)->startReview($request->user()));

        return back();
    }

    public function decide(ReviewLossRequest $request, IncomeLossReport $item)
    {
        Gate::authorize('review', $item);
        DB::transaction(fn () => IncomeLossReport::lockForUpdate()->findOrFail($item->id)->decide($request->user(), LossReportStatus::from($request->validated('decision')), $request->validated('review_note'), $request->validated('verified_centavos')));

        return back();
    }
}
