<?php

namespace App\Models;

use App\Domain\Farming\Enums\SeasonStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class FarmPlot extends Model
{
    use HasFactory;

    protected $fillable = ['farm_id', 'name', 'area_ha', 'boundary'];

    protected $casts = ['area_ha' => 'decimal:4', 'boundary' => 'array'];

    public function farm()
    {
        return $this->belongsTo(Farm::class);
    }

    public function seasons()
    {
        return $this->hasMany(CropSeason::class);
    }

    public function startSeason(CropSeason $season): void
    {
        DB::transaction(function () use ($season) {
            $plot = self::lockForUpdate()->findOrFail($this->id);
            $current = $plot->seasons()->lockForUpdate()->findOrFail($season->id);
            abort_if($plot->seasons()->where('status', 'active')->exists() || $current->planted_on->isFuture(), 422);
            abort_unless($current->status->canTransitionTo(SeasonStatus::Active), 422);
            $current->status = SeasonStatus::Active;
            $current->save();
            $season->refresh();
        });
    }
}
