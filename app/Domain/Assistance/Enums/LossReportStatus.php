<?php

namespace App\Domain\Assistance\Enums;

enum LossReportStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case Returned = 'returned';
    case UnderReview = 'under_review';
    case Verified = 'verified';
    case Rejected = 'rejected';

    public function canTransitionTo(self $next): bool
    {
        return match ($this) {
            self::Draft => in_array($next, [self::Submitted], true),
            self::Submitted => in_array($next, [self::UnderReview], true),
            self::Returned => in_array($next, [self::Submitted], true),
            self::UnderReview => in_array($next, [self::Verified, self::Rejected, self::Returned], true),
            default => false,
        };
    }
}
