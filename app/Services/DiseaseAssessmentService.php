<?php

namespace App\Services;

use App\Domain\CropHealth\Contracts\DiseaseClassifier;
use App\Domain\CropHealth\Enums\AssessmentStatus;
use App\Domain\CropHealth\Enums\DiseaseLabel;
use App\Domain\CropHealth\Enums\Severity;
use App\Domain\CropHealth\Events\AssessmentCompleted;
use App\Jobs\ProcessDiseaseAssessment;
use App\Models\CropSeason;
use App\Models\DiseaseAssessment;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class DiseaseAssessmentService
{
    public function __construct(private DiseaseClassifier $classifier) {}

    public function submit(CropSeason $season, User $actor, UploadedFile $file): DiseaseAssessment
    {
        $image = @imagecreatefromstring($file->get());
        if (! $image) {
            throw ValidationException::withMessages(['image' => __('health.invalid')]);
        }
        ob_start();
        $ok = imagejpeg($image, null, 90);
        $jpeg = ob_get_clean();
        $path = 'assessments/'.bin2hex(random_bytes(24)).'.jpg';
        if (! $ok || ! $jpeg || ! Storage::disk('local')->put($path, $jpeg)) {
            throw new \RuntimeException('Image storage unavailable');
        }

        return DB::transaction(function () use ($path, $season, $actor) {
            $a = DiseaseAssessment::create(['crop_season_id' => $season->id, 'requested_by' => $actor->id, 'image_path' => $path]);
            ProcessDiseaseAssessment::dispatch($a->id)->afterCommit();

            return $a;
        });
    }

    public function retry(DiseaseAssessment $assessment): void
    {
        DB::transaction(function () use ($assessment) {
            $a = DiseaseAssessment::lockForUpdate()->findOrFail($assessment->id);
            abort_unless($a->status === AssessmentStatus::Failed, 409);
            $a->transition(AssessmentStatus::Queued);
            $a->failure_reason = null;
            $a->save();
            ProcessDiseaseAssessment::dispatch($a->id)->afterCommit();
        });
    }

    public function process(int $id): void
    {
        $a = DB::transaction(function () use ($id) {
            $a = DiseaseAssessment::lockForUpdate()->findOrFail($id);
            if ($a->status === AssessmentStatus::Queued) {
                $a->transition(AssessmentStatus::Processing);
                $a->save();
            }

            return $a;
        });
        if ($a->status !== AssessmentStatus::Processing) {
            return;
        }
        try {
            $result = $this->classifier->classify(Storage::disk('local')->get($a->image_path));
        } catch (\Throwable) {
            throw new \RuntimeException('Classification unavailable');
        }
        DB::transaction(function () use ($id, $result) {
            $a = DiseaseAssessment::lockForUpdate()->findOrFail($id);
            if ($a->status !== AssessmentStatus::Processing) {
                return;
            }
            $a->transition(AssessmentStatus::Completed);
            $a->label = $result->label;
            $a->confidence = $result->confidence->value;
            $a->model_version = $result->modelVersion;
            $a->completed_at = now();
            $a->save();
            $uncertain = $result->confidence->uncertain();
            $a->advisory()->create(['template_key' => $uncertain ? 'uncertain' : $result->label->value, 'template_version' => 1, 'severity' => $uncertain ? Severity::Unknown : ($result->label === DiseaseLabel::Healthy ? Severity::None : Severity::Warning)]);
            event(new AssessmentCompleted($a->id, $a->requested_by));
        });
    }

    public function fail(int $id): void
    {
        DB::transaction(function () use ($id) {
            $assessment = DiseaseAssessment::lockForUpdate()->find($id);
            if ($assessment?->status !== AssessmentStatus::Processing) {
                return;
            }
            $assessment->transition(AssessmentStatus::Failed);
            $assessment->failure_reason = 'classification_unavailable';
            $assessment->save();
        });
    }
}
