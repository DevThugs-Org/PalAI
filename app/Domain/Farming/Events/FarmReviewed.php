<?php

namespace App\Domain\Farming\Events;

use App\Domain\Oversight\Contracts\AuditableEvent;

final readonly class FarmReviewed implements AuditableEvent
{
    public function __construct(public int $subjectId, public ?int $actorId, public string $decision) {}
}
