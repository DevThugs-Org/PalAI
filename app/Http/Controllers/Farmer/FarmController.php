<?php

namespace App\Http\Controllers\Farmer;

use App\Domain\Farming\Enums\SeasonStatus;
use App\Http\Requests\Farmer\StoreFarmRequest;
use App\Http\Requests\Farmer\StorePlotRequest;
use App\Http\Requests\Farmer\StoreSeasonRequest;
use App\Http\Requests\Farmer\TransitionSeasonRequest;
use App\Models\CropSeason;
use App\Models\Farm;
use App\Models\FarmPlot;
use Illuminate\Support\Facades\Gate;

class FarmController
{
    public function index()
    {
        return view('farmer.farms.index', ['farms' => Farm::visibleTo(auth()->user())->with('plots.seasons')->latest('id')->paginate(10)]);
    }

    public function store(StoreFarmRequest $request)
    {
        $farm = new Farm(['user_id' => $request->user()->id]);
        $farm->revise($request->validated());

        return back();
    }

    public function update(StoreFarmRequest $request, Farm $farm)
    {
        Gate::authorize('update', $farm);
        $farm->revise($request->validated());

        return back();
    }

    public function submit(Farm $farm)
    {
        Gate::authorize('update', $farm);
        $farm->submit();

        return back();
    }

    public function plot(StorePlotRequest $request, Farm $farm)
    {
        Gate::authorize('update', $farm);
        $farm->addPlot($request->validated());

        return back();
    }

    public function season(StoreSeasonRequest $request, FarmPlot $plot)
    {
        Gate::authorize('update', $plot->farm);
        $plot->seasons()->create($request->validated());

        return back();
    }

    public function transition(TransitionSeasonRequest $request, CropSeason $season)
    {
        Gate::authorize('update', $season->farmPlot->farm);
        $status = $request->enum('status', SeasonStatus::class);
        if ($status === SeasonStatus::Active) {
            $season->farmPlot->startSeason($season);
        } else {
            $season->finish($status, $request->validated('ended_on'));
        }

        return back();
    }
}
