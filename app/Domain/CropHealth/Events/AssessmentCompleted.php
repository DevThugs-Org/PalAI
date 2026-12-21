<?php

namespace App\Domain\CropHealth\Events;

use App\Domain\Oversight\Contracts\AuditableEvent;

final readonly class AssessmentCompleted implements AuditableEvent
{
    public function __construct(public int $subjectId, public ?int $actorId) {}
}
