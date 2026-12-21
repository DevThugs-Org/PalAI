<?php

namespace App\Models;

use App\Domain\Knowledge\Enums\MaterialStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class InfoMaterial extends Model
{
    use HasFactory;

    protected $fillable = ['title', 'category', 'body', 'locale'];

    protected $attributes = ['status' => 'draft'];

    protected $casts = ['status' => MaterialStatus::class, 'published_at' => 'datetime'];

    public function transition(MaterialStatus $next): void
    {
        $this->changeStatus($next);
        if ($next === MaterialStatus::Published) {
            $this->published_at = now();
        }
        $this->save();
    }

    private function changeStatus(MaterialStatus $next): void
    {
        if (! $this->status->canTransitionTo($next)) {
            throw ValidationException::withMessages(['status' => __('assistance.invalid')]);
        }
        $this->status = $next;
    }

    protected static function booted(): void
    {
        static::saving(function (self $record) {
            if ($record->exists && $record->isDirty('status') && ! $record->getOriginal('status')->canTransitionTo($record->status)) {
                throw ValidationException::withMessages(['status' => __('assistance.invalid')]);
            }
        });
    }
}
