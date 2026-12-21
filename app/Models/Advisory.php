<?php

namespace App\Models;

use App\Domain\CropHealth\Enums\Severity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Advisory extends Model
{
    use HasFactory;

    protected $fillable = ['template_key', 'template_version', 'severity'];

    protected $casts = ['severity' => Severity::class];

    public function diseaseAssessment()
    {
        return $this->belongsTo(DiseaseAssessment::class);
    }
}
