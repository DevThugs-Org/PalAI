<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Assistance\Enums\ApplicationStatus;
use App\Http\Requests\Admin\ReviewApplicationRequest;
use App\Models\AssistanceApplication;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ApplicationReviewController
{
    public function index()
    {
        return view('admin.applications.index', ['items' => AssistanceApplication::with(['user', 'program'])->where('status', '!=', 'draft')->latest('updated_at')->paginate(15)]);
    }

    public function start(Request $request, AssistanceApplication $item)
    {
        Gate::authorize('review', $item);
        DB::transaction(fn () => AssistanceApplication::lockForUpdate()->findOrFail($item->id)->startReview($request->user()));

        return back();
    }

    public function decide(ReviewApplicationRequest $request, AssistanceApplication $item)
    {
        Gate::authorize('review', $item);
        DB::transaction(fn () => AssistanceApplication::lockForUpdate()->findOrFail($item->id)->decide($request->user(), ApplicationStatus::from($request->validated('decision')), $request->validated('review_note')));

        return back();
    }
}
