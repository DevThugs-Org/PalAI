<?php

namespace App\Http\Controllers\Farmer;

use App\Http\Requests\Farmer\SaveApplicationRequest;
use App\Http\Requests\Farmer\SaveLossRequest;
use App\Models\AssistanceApplication;
use App\Models\AssistanceProgram;
use App\Models\CropSeason;
use App\Models\IncomeLossReport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class AssistanceController
{
    public function index(Request $request)
    {
        $id = $request->user()->id;

        return view('farmer.assistance.index', [
            'programs' => AssistanceProgram::latest('opens_on')->get(),
            'applications' => AssistanceApplication::where('user_id', $id)->get()->keyBy('assistance_program_id'),
            'seasons' => CropSeason::with('farmPlot.farm')->whereHas('farmPlot.farm', fn ($q) => $q->where('user_id', $id))->get(),
            'reports' => IncomeLossReport::where('user_id', $id)->latest('id')->get(),
        ]);
    }

    public function apply(SaveApplicationRequest $request, AssistanceProgram $program)
    {
        Gate::authorize('apply', $program);
        DB::transaction(function () use ($request, $program) {
            AssistanceProgram::lockForUpdate()->findOrFail($program->id)->requireOpen();
            $id = $request->user()->id;
            if (AssistanceApplication::where(['assistance_program_id' => $program->id, 'user_id' => $id])->exists()) {
                throw ValidationException::withMessages(['program' => __('assistance.duplicate')]);
            }
            $application = new AssistanceApplication;
            $application->user_id = $id;
            $application->assistance_program_id = $program->id;
            $application->details = $request->validated();
            $application->save();
        });

        return back();
    }

    public function edit(SaveApplicationRequest $request, AssistanceApplication $application)
    {
        DB::transaction(function () use ($request, $application) {
            $item = AssistanceApplication::lockForUpdate()->findOrFail($application->id);
            Gate::authorize('update', $item);
            $item->update(['details' => $request->validated()]);
        });

        return back();
    }

    public function transition(AssistanceApplication $application, string $action)
    {
        DB::transaction(function () use ($application, $action) {
            $item = AssistanceApplication::lockForUpdate()->findOrFail($application->id);
            Gate::authorize('manage', $item);
            match ($action) {
                'submit' => $item->submit(),'withdraw' => $item->withdraw(),'reopen' => $item->reopen(),default => abort(404)
            };
        });

        return back();
    }

    public function saveLoss(SaveLossRequest $request, ?IncomeLossReport $report = null)
    {
        DB::transaction(function () use ($report, $request) {
            $item = $report ? IncomeLossReport::lockForUpdate()->findOrFail($report->id) : new IncomeLossReport;
            if ($item->exists) {
                Gate::authorize('update', $item);
            }
            $season = CropSeason::findOrFail($request->validated('crop_season_id'));
            abort_unless($season->farmPlot->farm->user_id === $request->user()->id, 403);
            $item->user_id = $request->user()->id;
            $item->fill($request->safe()->except('evidence'));
            if ($request->hasFile('evidence')) {
                $previous = $item->evidence_path;
                if ($previous) {
                    DB::afterCommit(fn () => Storage::disk('local')->delete($previous));
                }
                $item->evidence_path = $request->file('evidence')->store('losses', 'local') ?: abort(500);
            }
            $item->save();
        });

        return back();
    }

    public function submitLoss(IncomeLossReport $report)
    {
        DB::transaction(function () use ($report) {
            $item = IncomeLossReport::lockForUpdate()->findOrFail($report->id);
            Gate::authorize('update', $item);
            $item->submit();
        });

        return back();
    }

    public function evidence(IncomeLossReport $report)
    {
        Gate::authorize('view', $report);

        return Storage::disk('local')->download($report->evidence_path);
    }
}
