<?php

namespace App\Models;

use App\Domain\Assistance\Rules\ProgramOpenRule;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class AssistanceProgram extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'description', 'eligibility', 'opens_on', 'closes_on'];

    protected $casts = ['opens_on' => 'date', 'closes_on' => 'date'];

    protected static function booted(): void
    {
        static::saving(function (self $program) {
            if ($program->closes_on->lt($program->opens_on)) {
                throw ValidationException::withMessages(['closes_on' => __('assistance.invalid')]);
            }
        });
    }

    public function isOpen(): bool
    {
        return ProgramOpenRule::includes($this->opens_on, $this->closes_on, today());
    }

    public function requireOpen(): void
    {
        if (! $this->isOpen()) {
            throw ValidationException::withMessages(['program' => __('assistance.closed')]);
        }
    }
}
