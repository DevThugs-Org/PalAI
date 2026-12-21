<?php

namespace App\Models;

use App\Domain\CropHealth\Enums\AssessmentStatus;
use App\Domain\CropHealth\Enums\DiseaseLabel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DiseaseAssessment extends Model
{
    use HasFactory;

    protected $fillable = ['crop_season_id', 'requested_by', 'image_path'];

    protected $hidden = ['image_path'];

    protected $attributes = ['status' => 'queued'];

    protected $casts = ['status' => AssessmentStatus::class, 'label' => DiseaseLabel::class, 'completed_at' => 'datetime'];

    public function cropSeason()
    {
        return $this->belongsTo(CropSeason::class);
    }

    public function advisory()
    {
        return $this->hasOne(Advisory::class);
    }

    public function transition(AssessmentStatus $next): void
    {
        if (! $this->status->canTransitionTo($next)) {
            throw new \DomainException;
        }
        $this->status = $next;
    }
}
