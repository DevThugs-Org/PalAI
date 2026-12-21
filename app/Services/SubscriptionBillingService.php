<?php

namespace App\Services;

use App\Domain\Billing\Enums\SubscriptionStatus;
use App\Domain\Billing\Rules\PeriodOverlapRule;
use App\Models\Association;
use App\Models\Subscription;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubscriptionBillingService
{
    public function request(Association $group, array $data, int $actor): Subscription
    {
        return DB::transaction(function () use ($group, $data, $actor) {
            Association::lockForUpdate()->findOrFail($group->id);
            foreach ($group->subscriptions()->where('status', '!=', 'cancelled')->where('ends_on', '>=', $data['starts_on'])->cursor() as $existing) {
                if (PeriodOverlapRule::overlaps($data['starts_on'], $data['ends_on'], $existing->starts_on->toDateString(), $existing->ends_on->toDateString())) {
                    throw ValidationException::withMessages(['starts_on' => __('billing.overlap')]);
                }
            }
            $period = $group->subscriptions()->create($data);
            app(AuditLogService::class)->record('SubscriptionRequested', $period->id, $actor);

            return $period;
        });
    }

    public function activate(Subscription $period, int $actor): void
    {
        $period->transition(SubscriptionStatus::Active, $actor);
    }

    public function cancel(Subscription $period, int $actor): void
    {
        $period->transition(SubscriptionStatus::Cancelled, $actor);
    }

    public function expire(): void
    {
        Subscription::where('status', 'active')->where('ends_on', '<', today()->toDateString())->eachById(fn ($p) => $p->transition(SubscriptionStatus::Expired, null));
    }
}
