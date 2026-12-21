<?php

namespace App\Domain\Assistance\Enums;

enum ApplicationStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case Withdrawn = 'withdrawn';
    case UnderReview = 'under_review';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function canTransitionTo(self $next): bool
    {
        return match ($this) {
            self::Draft => in_array($next, [self::Submitted], true),
            self::Submitted => in_array($next, [self::UnderReview, self::Withdrawn], true),
            self::Withdrawn => in_array($next, [self::Draft], true),
            self::UnderReview => in_array($next, [self::Approved, self::Rejected], true),
            default => false,
        };
    }
}
