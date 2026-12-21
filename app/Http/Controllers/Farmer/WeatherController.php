<?php

namespace App\Http\Controllers\Farmer;

use App\Http\Controllers\Controller;
use App\Models\Farm;
use App\Services\WeatherService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class WeatherController extends Controller
{
    public function __invoke(Request $request, WeatherService $service)
    {
        $request->validate(['farm' => 'sometimes|integer']);
        $farms = Farm::where('user_id', $request->user()->id)->get();
        $farm = $request->has('farm') ? Farm::findOrFail($request->integer('farm')) : $farms->first();
        if ($farm) {
            Gate::authorize('view', $farm);
        }
        $data = $farm ? $service->current($farm) : null;

        return view('farmer.weather.index', compact('farms', 'farm', 'data'));
    }
}
