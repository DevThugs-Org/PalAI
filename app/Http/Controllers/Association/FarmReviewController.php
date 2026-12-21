<?php

namespace App\Http\Controllers\Association;

use App\Domain\Farming\Enums\FarmStatus;
use App\Http\Requests\Association\ReviewFarmRequest;
use App\Models\Farm;
use App\Notifications\ReviewDecision;

class FarmReviewController
{
    public function index()
    {
        return view('association.farms.index', ['farms' => Farm::visibleTo(auth()->user())->with('user', 'plots')->where('status', 'submitted')->paginate(10)]);
    }

    public function review(ReviewFarmRequest $request, Farm $farm)
    {
        $farm->review($request->enum('status', FarmStatus::class), $request->user(), $request->validated('review_note'));
        $farm->user->notify(new ReviewDecision($farm->name.' • '.__('farming.'.$farm->status->value, [], $farm->user->locale).' '.$farm->review_note));

        return back();
    }
}
