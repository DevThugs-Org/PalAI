<?php

namespace App\Domain\CropHealth\Enums;

enum AssessmentStatus: string
{
    case Queued = 'queued';
    case Processing = 'processing';
    case Failed = 'failed';
    case Completed = 'completed';

    public function canTransitionTo(self $next): bool
    {
        return match ($this) {
            self::Queued => $next === self::Processing,
            self::Processing => in_array($next, [self::Completed, self::Failed], true),
            self::Failed => $next === self::Queued,
            self::Completed => false,
        };
    }
}
