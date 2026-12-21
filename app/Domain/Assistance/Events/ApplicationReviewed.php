<?php

namespace App\Domain\Assistance\Events;

use App\Domain\Oversight\Contracts\AuditableEvent;

final readonly class ApplicationReviewed implements AuditableEvent
{
    public function __construct(public int $subjectId, public ?int $actorId, public string $decision) {}
}
