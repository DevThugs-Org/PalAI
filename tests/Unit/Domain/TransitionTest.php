<?php

namespace Tests\Unit\Domain;

use App\Domain\Billing\Rules\PeriodOverlapRule;
use App\Domain\Membership\Enums\MembershipStatus;
use PHPUnit\Framework\TestCase;

class TransitionTest extends TestCase
{
    public function test_membership_transitions_and_inclusive_billing_dates(): void
    {
        $allowed = ['pending' => ['active', 'rejected'], 'active' => ['suspended', 'left'], 'suspended' => ['active', 'left'], 'rejected' => ['pending']];
        foreach (MembershipStatus::cases() as $from) {
            foreach (MembershipStatus::cases() as $to) {
                $this->assertSame(in_array($to->value, $allowed[$from->value] ?? []), $from->canTransitionTo($to));
            }
        }
        $this->assertTrue(PeriodOverlapRule::overlaps('2026-01-01', '2026-01-31', '2026-01-31', '2026-02-28'));
        $this->assertFalse(PeriodOverlapRule::overlaps('2026-01-01', '2026-01-31', '2026-02-01', '2026-02-28'));
    }
}
