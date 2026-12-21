<?php

namespace App\Domain\Billing\Events;

use App\Domain\Oversight\Contracts\AuditableEvent;

final readonly class SubscriptionStatusChanged implements AuditableEvent
{
    public function __construct(public int $subjectId, public ?int $actorId, public ?string $state = null) {}
}
