<?php

namespace App\Http\Controllers\Farmer;

use App\Domain\Farming\ValueObjects\Money;
use App\Http\Requests\Farmer\StoreHarvestRequest;
use App\Models\CropSeason;
use Illuminate\Support\Facades\Gate;

class HarvestController
{
    private function seasons()
    {
        return CropSeason::whereHas('farmPlot.farm', fn ($q) => $q->visibleTo(auth()->user()))->with('farmPlot.farm')->latest('id');
    }

    public function index()
    {
        return view('farmer.harvests.index', ['seasons' => $this->seasons()->with('harvests')->paginate(10)]);
    }

    public function store(StoreHarvestRequest $request, CropSeason $season)
    {
        Gate::authorize('update', $season->farmPlot->farm);
        $season->recordHarvest($request->safe()->except('price_per_kg') + ['price_per_kg_centavos' => Money::pesos($request->validated('price_per_kg'))->centavos]);

        return back();
    }
}
