<?php

namespace App\Http\Controllers\Farmer;

use App\Http\Controllers\Controller;
use App\Models\Farm;
use App\Services\ForecastService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ForecastController extends Controller
{
    public function __invoke(Request $request, ForecastService $service)
    {
        $request->validate(['farm' => 'sometimes|integer']);
        $farms = Farm::where('user_id', $request->user()->id)->get();
        $farm = $request->has('farm') ? Farm::findOrFail($request->integer('farm')) : $farms->first();
        if ($farm) {
            Gate::authorize('view', $farm);
        }
        $data = $farm ? $service->estimate($farm) : null;

        return view('farmer.forecasts.index', compact('farms', 'farm', 'data'));
    }
}
