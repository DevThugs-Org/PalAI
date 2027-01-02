<?php

namespace App\Models;

use App\Domain\Farming\Enums\FarmStatus;
use App\Domain\Farming\Events\FarmReviewed;
use App\Domain\Farming\Rules\PlotAreaRule;
use App\Domain\Farming\ValueObjects\Area;
use App\Services\GeoService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Farm extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'name', 'area_ha', 'latitude', 'longitude', 'boundary', 'status', 'reviewed_by', 'review_note'];

    protected $casts = ['area_ha' => 'decimal:4', 'latitude' => 'decimal:7', 'longitude' => 'decimal:7', 'boundary' => 'array', 'status' => FarmStatus::class];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function plots()
    {
        return $this->hasMany(FarmPlot::class);
    }

    protected $attributes = ['status' => 'draft'];

    public function scopeVisibleTo($query, User $user)
    {
        if ($user->role->name === 'admin') {
            return $query;
        }
        if ($user->role->name === 'farmer') {
            return $query->where('user_id', $user->id);
        }

        return $query->whereIn('user_id', AssociationMember::select('user_id')->where('association_id', $user->officerAssociationId())->where('status', 'active')->where('position', 'member'));
    }

    public function revise(array $data): void
    {
        DB::transaction(function () use ($data) {
            $farm = $this->exists ? self::lockForUpdate()->findOrFail($this->id) : $this;
            abort_if($farm->status === FarmStatus::Submitted, 422);
            $plots = $farm->exists ? $farm->plots : collect();
            abort_unless(PlotAreaRule::fits(new Area($data['area_ha']), $plots->pluck('area_ha')), 422);
            (new GeoService)->check($data['boundary'] ?? null, $plots->pluck('boundary'));
            $farm->fill($data);
            if ($farm->status === FarmStatus::Verified && $farm->isDirty(['area_ha', 'boundary', 'latitude', 'longitude'])) {
                $farm->transition(FarmStatus::Draft);
            }
            $farm->save();
            $this->refresh();
        });
    }

    public function addPlot(array $data): void
    {
        DB::transaction(function () use ($data) {
            $farm = self::lockForUpdate()->findOrFail($this->id);
            abort_if($farm->status === FarmStatus::Submitted, 422);
            abort_unless(PlotAreaRule::fits(new Area($farm->area_ha), $farm->plots->pluck('area_ha')->push($data['area_ha'])), 422);
            (new GeoService)->check($farm->boundary, [$data['boundary'] ?? null]);
            $farm->plots()->create($data);
        });
    }

    private function transition(FarmStatus $next): void
    {
        abort_unless($this->status->canTransitionTo($next), 422);
        $this->status = $next;
    }

    public function submit(): void
    {
        DB::transaction(function () {
            $farm = self::lockForUpdate()->findOrFail($this->id);
            $farm->transition(FarmStatus::Submitted);
            $farm->review_note = $farm->reviewed_by = null;
            $farm->save();
            $this->refresh();
        });
    }

    public function review(FarmStatus $next, User $actor, ?string $note): void
    {
        DB::transaction(function () use ($next, $actor, $note) {
            $farm = self::lockForUpdate()->findOrFail($this->id);
            abort_unless($actor->can('review', $farm), 403);
            abort_unless($farm->status === FarmStatus::Submitted && ($next !== FarmStatus::Returned || filled($note)), 422);
            $farm->transition($next);
            $farm->review_note = $note;
            $farm->reviewed_by = $actor->id;
            $farm->save();
            event(new FarmReviewed($farm->id, $actor->id, $next->value));
            $this->refresh();
        });
    }
}
