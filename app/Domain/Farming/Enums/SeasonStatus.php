<?php

namespace App\Domain\Farming\Enums;

enum SeasonStatus: string
{
    case Planned = 'planned';
    case Active = 'active';
    case Harvested = 'harvested';
    case Cancelled = 'cancelled';
    case Abandoned = 'abandoned';

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, match ($this) {
            self::Planned => [self::Active, self::Cancelled],self::Active => [self::Harvested, self::Abandoned],self::Harvested => [],self::Cancelled => [],self::Abandoned => [],
        }, true);
    }
}
