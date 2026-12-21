<?php

namespace App\Http\Controllers\Farmer;

use App\Domain\Farming\ValueObjects\Money;
use App\Http\Requests\Farmer\StoreExpenseRequest;
use App\Models\CropSeason;
use Illuminate\Support\Facades\Gate;

class ExpenseController
{
    private function seasons()
    {
        return CropSeason::whereHas('farmPlot.farm', fn ($q) => $q->visibleTo(auth()->user()))->with('farmPlot.farm')->latest('id');
    }

    public function index()
    {
        return view('farmer.expenses.index', ['seasons' => $this->seasons()->with('expenses')->paginate(10)]);
    }

    public function store(StoreExpenseRequest $request, CropSeason $season)
    {
        Gate::authorize('update', $season->farmPlot->farm);
        $season->expenses()->create($request->safe()->except('amount') + ['amount_centavos' => Money::pesos($request->validated('amount'))->centavos]);

        return back();
    }
}
