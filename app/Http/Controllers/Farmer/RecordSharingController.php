<?php

namespace App\Http\Controllers\Farmer;

use App\Http\Requests\Farmer\ShareAssociationRecordsRequest;
use App\Models\AssociationMember;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Support\Facades\DB;

class RecordSharingController
{
    public function update(ShareAssociationRecordsRequest $request, AssociationMember $member, AuditLogService $audit)
    {
        abort_unless($member->user_id === $request->user()->id && $member->position->value === 'member', 403);
        DB::transaction(function () use ($request, $member, $audit) {
            User::lockForUpdate()->findOrFail($member->user_id);
            $membership = AssociationMember::lockForUpdate()->findOrFail($member->id);
            abort_unless($membership->status->value === 'active', 403);
            $share = $request->boolean('share');
            if (($membership->records_shared_at !== null) === $share) {
                return;
            }
            $membership->records_shared_at = $share ? now() : null;
            $membership->save();
            $audit->record($share ? 'RecordSharingGranted' : 'RecordSharingWithdrawn', $membership->id, $request->user()->id, [
                'association_id' => $membership->association_id, 'purpose' => 'association_records_v1',
            ]);
        });

        return back()->with('status', __('portal.saved'));
    }
}
