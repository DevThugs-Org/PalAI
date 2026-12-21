<?php

namespace App\Domain\Membership\Enums;

enum MembershipStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case Rejected = 'rejected';
    case Suspended = 'suspended';
    case Left = 'left';

    public function canTransitionTo(self $next): bool
    {
        return match ($this) {
            self::Pending => in_array($next, [self::Active, self::Rejected], true),self::Rejected => in_array($next, [self::Pending], true),self::Active => in_array($next, [self::Suspended, self::Left], true),self::Suspended => in_array($next, [self::Active, self::Left], true),default => false
        };
    }
}
