<?php

namespace App\Http\Controllers\Farmer;

use App\Http\Requests\Farmer\ImportJournalRequest;
use App\Http\Requests\Farmer\StoreActivityRequest;
use App\Models\CropSeason;
use App\Services\JournalImporter;
use Illuminate\Support\Facades\Gate;

class ActivityController
{
    private function seasons()
    {
        return CropSeason::whereHas('farmPlot.farm', fn ($q) => $q->visibleTo(auth()->user()))->with('farmPlot.farm')->latest('id');
    }

    public function index()
    {
        return view('farmer.activities.index', ['seasons' => $this->seasons()->with('activities.inputs')->paginate(10)]);
    }

    public function store(StoreActivityRequest $request, CropSeason $season)
    {
        Gate::authorize('update', $season->farmPlot->farm);
        $season->logActivity($request->validated());

        return back();
    }

    public function journal()
    {
        return view('farmer.activities.import', ['seasons' => $this->seasons()->get()]);
    }

    public function import(ImportJournalRequest $request, JournalImporter $importer)
    {
        return response()->json(['saved' => $importer->save($request->user(), $request->validated('entries'))]);
    }
}
