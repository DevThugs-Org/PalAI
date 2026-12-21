<?php

namespace App\Domain\Membership\Events;

use App\Domain\Oversight\Contracts\AuditableEvent;

final readonly class MembershipStatusChanged implements AuditableEvent
{
    public function __construct(public int $subjectId, public ?int $actorId, public ?string $state = null) {}
}
