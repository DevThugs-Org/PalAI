<?php

namespace App\Models;

use App\Domain\Assistance\Enums\ApplicationStatus;
use App\Domain\Assistance\Events\ApplicationReviewed;
use App\Notifications\ReviewDecision;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

class AssistanceApplication extends Model
{
    use HasFactory;

    protected $attributes = ['status' => 'draft'];

    protected $casts = ['status' => ApplicationStatus::class, 'details' => 'array', 'submitted_at' => 'datetime'];

    protected $fillable = ['details'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(AssistanceProgram::class, 'assistance_program_id');
    }

    private function changeStatus(ApplicationStatus $next): void
    {
        if (! $this->status->canTransitionTo($next)) {
            throw ValidationException::withMessages(['status' => __('assistance.invalid')]);
        }
        $this->status = $next;
    }

    protected static function booted(): void
    {
        static::saving(function (self $record) {
            if (! $record->exists || $record->isDirty('details') || ($record->isDirty('status') && $record->status === ApplicationStatus::Submitted)) {
                $record->program()->lockForUpdate()->firstOrFail()->requireOpen();
            }
            if ($record->exists && $record->isDirty(['details']) && ! in_array($record->getOriginal('status'), [ApplicationStatus::Draft], true)) {
                throw ValidationException::withMessages(['status' => __('assistance.invalid')]);
            }
            if ($record->exists && $record->isDirty('status') && ! $record->getOriginal('status')->canTransitionTo($record->status)) {
                throw ValidationException::withMessages(['status' => __('assistance.invalid')]);
            }
        });
    }

    public function editable(): bool
    {
        return in_array($this->status, [ApplicationStatus::Draft], true);
    }

    public function submit(): void
    {
        $this->submitted_at = now();
        $this->changeStatus(ApplicationStatus::Submitted);
        $this->save();
    }

    public function withdraw(): void
    {
        $this->changeStatus(ApplicationStatus::Withdrawn);
        $this->save();
    }

    public function reopen(): void
    {
        $this->changeStatus(ApplicationStatus::Draft);
        $this->save();
    }

    public function startReview(User $admin): void
    {
        $this->changeStatus(ApplicationStatus::UnderReview);
        $this->reviewed_by = $admin->id;
        $this->save();
        event(new ApplicationReviewed($this->id, $admin->id, $this->status->value));
    }

    public function decide(User $admin, ApplicationStatus $decision, string $reason): void
    {
        if ($this->status !== ApplicationStatus::UnderReview || blank($reason)) {
            throw ValidationException::withMessages(['status' => __('assistance.invalid')]);
        }

        $this->changeStatus($decision);
        $this->review_note = $reason;
        $this->reviewed_by = $admin->id;
        $this->save();
        event(new ApplicationReviewed($this->id, $admin->id, $decision->value));
        $locale = $this->user->getRawOriginal('locale') ?: 'en';
        $this->user->notify(new ReviewDecision(__('assistance.applications', [], $locale).' #'.$this->id.' · '.__('assistance.'.$decision->value, [], $locale).' — '.$reason));
    }
}
