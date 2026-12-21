<?php

namespace App\Domain\Knowledge\Enums;

enum MaterialStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Archived = 'archived';

    public function canTransitionTo(self $next): bool
    {
        return match ($this) {
            self::Draft => in_array($next, [self::Published], true),
            self::Published => in_array($next, [self::Archived], true),
            self::Archived => in_array($next, [self::Draft], true),

        };
    }
}
