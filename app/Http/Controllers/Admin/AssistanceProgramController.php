<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\StoreProgramRequest;
use App\Models\AssistanceProgram;
use Illuminate\Support\Facades\Gate;

class AssistanceProgramController
{
    public function index()
    {
        return view('admin.assistance.index', ['programs' => AssistanceProgram::latest('id')->paginate(12)]);
    }

    public function save(StoreProgramRequest $request, ?AssistanceProgram $program = null)
    {
        $program ??= new AssistanceProgram;
        Gate::authorize('manage', $program);
        $program->fill($request->validated())->save();

        return back();
    }
}
