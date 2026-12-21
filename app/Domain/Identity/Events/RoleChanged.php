<?php

namespace App\Domain\Identity\Events;

use App\Domain\Oversight\Contracts\AuditableEvent;

final readonly class RoleChanged implements AuditableEvent
{
    public function __construct(public int $subjectId, public ?int $actorId, public ?string $state = null) {}
}
