<?php

namespace App\Domain\Farming\Enums;

enum FarmStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case Verified = 'verified';
    case Returned = 'returned';

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, match ($this) {
            self::Draft => [self::Submitted],self::Submitted => [self::Verified, self::Returned],self::Verified => [self::Draft],self::Returned => [self::Submitted],
        }, true);
    }
}
