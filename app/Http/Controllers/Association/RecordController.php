<?php

namespace App\Http\Controllers\Association;

use App\Models\Farm;

class RecordController
{
    public function index()
    {
        return view('association.records.index', ['farms' => Farm::visibleTo(auth()->user())->with('user', 'plots.seasons.activities.inputs', 'plots.seasons.expenses', 'plots.seasons.harvests')->paginate(10)]);
    }
}
