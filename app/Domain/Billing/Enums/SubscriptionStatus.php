<?php

namespace App\Domain\Billing\Enums;

enum SubscriptionStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case Cancelled = 'cancelled';
    case Expired = 'expired';

    public function canTransitionTo(self $next): bool
    {
        return match ($this) {
            self::Pending => in_array($next, [self::Active, self::Cancelled], true),self::Active => in_array($next, [self::Cancelled, self::Expired], true),default => false
        };
    }
}
