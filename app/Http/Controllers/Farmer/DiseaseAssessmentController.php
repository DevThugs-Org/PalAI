<?php

namespace App\Http\Controllers\Farmer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Farmer\StoreDiseaseAssessmentRequest;
use App\Models\CropSeason;
use App\Models\DiseaseAssessment;
use App\Services\DiseaseAssessmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class DiseaseAssessmentController extends Controller
{
    public function index(Request $request)
    {
        $seasons = CropSeason::with('farmPlot.farm')->whereHas('farmPlot.farm', fn ($q) => $q->where('user_id', $request->user()->id))->get();
        $assessments = DiseaseAssessment::whereIn('crop_season_id', $seasons->modelKeys())->latest('id')->paginate();

        return view('farmer.disease.index', compact('seasons', 'assessments'));
    }

    public function store(StoreDiseaseAssessmentRequest $request, DiseaseAssessmentService $service)
    {
        $season = CropSeason::findOrFail($request->integer('crop_season_id'));
        Gate::authorize('update', $season->farmPlot->farm);

        return to_route('farmer.disease.show', $service->submit($season, $request->user(), $request->file('image')));
    }

    public function show(DiseaseAssessment $assessment)
    {
        Gate::authorize('view', $assessment->cropSeason->farmPlot->farm);

        return view('farmer.disease.show', compact('assessment'));
    }

    public function photo(DiseaseAssessment $assessment)
    {
        Gate::authorize('view', $assessment->cropSeason->farmPlot->farm);

        return Storage::disk('local')->response($assessment->image_path, 'photo.jpg', ['Cache-Control' => 'private, no-store']);
    }

    public function retry(DiseaseAssessment $assessment, DiseaseAssessmentService $service)
    {
        Gate::authorize('update', $assessment->cropSeason->farmPlot->farm);
        $service->retry($assessment);

        return to_route('farmer.disease.show', $assessment);
    }
}
