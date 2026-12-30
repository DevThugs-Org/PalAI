<?php

namespace App\Models;

use App\Domain\Membership\Enums\MemberPosition;
use App\Domain\Membership\Enums\MembershipStatus;
use App\Domain\Membership\Events\MembershipStatusChanged;
use App\Services\AuditLogService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class AssociationMember extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'association_id', 'position'];

    protected $attributes = ['status' => 'pending', 'position' => 'member'];

    protected $casts = ['status' => MembershipStatus::class, 'position' => MemberPosition::class, 'joined_at' => 'datetime', 'records_shared_at' => 'datetime'];

    public function association()
    {
        return $this->belongsTo(Association::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function transition(MembershipStatus $next, int $actor): void
    {
        DB::transaction(function () use ($next, $actor) {
            User::lockForUpdate()->findOrFail($this->user_id);
            $member = self::lockForUpdate()->findOrFail($this->id);
            abort_unless($member->status->canTransitionTo($next), 422);
            if ($next === MembershipStatus::Active) {
                abort_if(self::where('user_id', $member->user_id)->where('status', 'active')->exists(), 422);
                $member->joined_at ??= now();
            }
            if ($next !== MembershipStatus::Active && $member->records_shared_at !== null) {
                $member->records_shared_at = null;
                app(AuditLogService::class)->record('RecordSharingWithdrawn', $member->id, $actor, ['reason' => 'membership_ended', 'association_id' => $member->association_id, 'purpose' => 'association_records_v1']);
            }
            $member->status = $next;
            $member->save();
            event(new MembershipStatusChanged($member->id, $actor, $next->value));
            $this->refresh();
        });
    }
}
