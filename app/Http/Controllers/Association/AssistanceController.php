<?php

namespace App\Http\Controllers\Association;

use App\Models\AssistanceProgram;

class AssistanceController
{
    public function index()
    {
        return view('association.assistance.index', ['programs' => AssistanceProgram::where('closes_on', '>=', today()->toDateString())->orderBy('opens_on')->paginate(10)]);
    }
}
