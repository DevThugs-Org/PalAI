<?php

namespace App\Models;

use App\Domain\Farming\Enums\ActivityType;
use App\Domain\Farming\Enums\GrowthStage;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FarmActivity extends Model
{
    use HasFactory;

    protected $fillable = ['crop_season_id', 'type', 'growth_stage', 'performed_at', 'notes', 'import_key'];

    protected $casts = ['type' => ActivityType::class, 'growth_stage' => GrowthStage::class, 'performed_at' => 'datetime'];

    public function cropSeason()
    {
        return $this->belongsTo(CropSeason::class);
    }

    public function inputs()
    {
        return $this->hasMany(InputRecord::class);
    }

    public function fromDateTime($value)
    {
        return $value === null ? null : $this->asDateTime($value)->format('Y-m-d H:i:s.v');
    }
}
