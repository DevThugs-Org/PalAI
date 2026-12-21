<?php

namespace App\Models;

use App\Domain\Farming\Enums\SeasonStatus;
use App\Domain\Farming\Rules\HarvestDateRule;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CropSeason extends Model
{
    use HasFactory;

    protected $fillable = ['farm_plot_id', 'variety', 'planted_on', 'ended_on', 'status'];

    protected $casts = ['planted_on' => 'date', 'ended_on' => 'date', 'status' => SeasonStatus::class];

    public function farmPlot()
    {
        return $this->belongsTo(FarmPlot::class);
    }

    public function activities()
    {
        return $this->hasMany(FarmActivity::class);
    }

    public function expenses()
    {
        return $this->hasMany(Expense::class);
    }

    public function harvests()
    {
        return $this->hasMany(Harvest::class);
    }

    protected $attributes = ['status' => 'planned'];

    public function finish(SeasonStatus $next, string $date): void
    {
        DB::transaction(function () use ($next, $date) {
            $s = self::lockForUpdate()->findOrFail($this->id);
            abort_unless($next !== SeasonStatus::Active && $s->status->canTransitionTo($next), 422);
            abort_if($date > today()->toDateString() || ($next !== SeasonStatus::Cancelled && $date < $s->planted_on->toDateString()) || $s->harvests()->whereDate('harvested_on', '>', $date)->exists(), 422);
            $s->status = $next;
            $s->ended_on = $date;
            $s->save();
            $this->refresh();
        });
    }

    public function recordHarvest(array $data): void
    {
        DB::transaction(function () use ($data) {
            $s = self::lockForUpdate()->findOrFail($this->id);
            abort_unless(in_array($s->status, [SeasonStatus::Active, SeasonStatus::Harvested]) && HarvestDateRule::valid($data['harvested_on'], $s->planted_on->toDateString(), $s->ended_on?->toDateString(), today()->toDateString()), 422);
            $s->harvests()->create($data);
        });
    }

    public function logActivity(array $data): void
    {
        DB::transaction(function () use ($data) {
            $activity = $this->activities()->create(array_diff_key($data, ['input' => true]));
            if (filled($data['input']['name'] ?? null)) {
                $activity->inputs()->create($data['input']);
            }
        });
    }
}
