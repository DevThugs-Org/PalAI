<?php

namespace App\Models;

use App\Domain\Assistance\Enums\LossCause;
use App\Domain\Assistance\Enums\LossReportStatus;
use App\Domain\Assistance\Events\LossReportReviewed;
use App\Notifications\ReviewDecision;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

class IncomeLossReport extends Model
{
    use HasFactory;

    protected $attributes = ['status' => 'draft'];

    protected $casts = ['status' => LossReportStatus::class, 'occurred_on' => 'date', 'cause' => LossCause::class];

    protected $fillable = ['cause', 'occurred_on', 'claimed_centavos', 'crop_season_id'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function season(): BelongsTo
    {
        return $this->belongsTo(CropSeason::class, 'crop_season_id');
    }

    private function changeStatus(LossReportStatus $next): void
    {
        if (! $this->status->canTransitionTo($next)) {
            throw ValidationException::withMessages(['status' => __('assistance.invalid')]);
        }
        $this->status = $next;
    }

    protected static function booted(): void
    {
        static::saving(function (self $record) {
            if ((! $record->exists || $record->isDirty(['crop_season_id', 'user_id'])) && ! $record->season()->whereHas('farmPlot.farm', fn ($query) => $query->where('user_id', $record->user_id))->exists()) {
                throw ValidationException::withMessages(['crop_season_id' => __('assistance.invalid')]);
            }
            if ($record->exists && $record->isDirty(['cause', 'occurred_on', 'claimed_centavos', 'crop_season_id', 'evidence_path']) && ! in_array($record->getOriginal('status'), [LossReportStatus::Draft, LossReportStatus::Returned], true)) {
                throw ValidationException::withMessages(['status' => __('assistance.invalid')]);
            }
            if ($record->exists && $record->isDirty('status') && ! $record->getOriginal('status')->canTransitionTo($record->status)) {
                throw ValidationException::withMessages(['status' => __('assistance.invalid')]);
            }
        });
    }

    public function editable(): bool
    {
        return in_array($this->status, [LossReportStatus::Draft, LossReportStatus::Returned], true);
    }

    public function submit(): void
    {

        $this->changeStatus(LossReportStatus::Submitted);
        $this->save();
    }

    public function startReview(User $admin): void
    {
        $this->changeStatus(LossReportStatus::UnderReview);
        $this->reviewed_by = $admin->id;
        $this->save();
        event(new LossReportReviewed($this->id, $admin->id, $this->status->value));
    }

    public function decide(User $admin, LossReportStatus $decision, string $reason, ?int $verified = null): void
    {
        if ($this->status !== LossReportStatus::UnderReview || blank($reason)) {
            throw ValidationException::withMessages(['status' => __('assistance.invalid')]);
        }
        if ($decision === LossReportStatus::Verified && ($verified === null || $verified < 0)) {
            throw ValidationException::withMessages(['verified_centavos' => __('assistance.invalid')]);
        }
        $this->verified_centavos = $decision === LossReportStatus::Verified ? $verified : null;
        $this->changeStatus($decision);
        $this->review_note = $reason;
        $this->reviewed_by = $admin->id;
        $this->save();
        event(new LossReportReviewed($this->id, $admin->id, $decision->value));
        $locale = $this->user->getRawOriginal('locale') ?: 'en';
        $this->user->notify(new ReviewDecision(__('assistance.losses', [], $locale).' #'.$this->id.' · '.__('assistance.'.$decision->value, [], $locale).' — '.$reason));
    }
}
