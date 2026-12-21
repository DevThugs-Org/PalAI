<?php

namespace App\Models;

use App\Domain\Billing\Enums\SubscriptionStatus;
use App\Domain\Billing\Events\SubscriptionStatusChanged;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Subscription extends Model
{
    use HasFactory;

    protected $fillable = ['association_id', 'plan', 'starts_on', 'ends_on', 'payment_reference', 'price_centavos'];

    protected $attributes = ['status' => 'pending'];

    protected $casts = ['status' => SubscriptionStatus::class, 'starts_on' => 'date', 'ends_on' => 'date'];

    public function association()
    {
        return $this->belongsTo(Association::class);
    }

    public function transition(SubscriptionStatus $next, ?int $actor): void
    {
        DB::transaction(function () use ($next, $actor) {
            $period = self::lockForUpdate()->findOrFail($this->id);
            abort_unless($period->status->canTransitionTo($next), 422);
            if ($next === SubscriptionStatus::Active) {
                abort_if($period->ends_on->lt(today()), 422);
                $period->confirmed_by = $actor;
            }
            $period->status = $next;
            $period->save();
            event(new SubscriptionStatusChanged($period->id, $actor, $next->value));
            $this->refresh();
        });
    }
}
