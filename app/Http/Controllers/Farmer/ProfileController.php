<?php

namespace App\Http\Controllers\Farmer;

use App\Domain\Membership\Enums\MembershipStatus;
use App\Domain\Membership\Events\MembershipStatusChanged;
use App\Http\Requests\Farmer\UpdateProfileRequest;
use App\Models\Association;
use App\Models\AssociationMember;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProfileController
{
    public function index(Request $request)
    {
        return view('farmer.profile.index', ['groups' => Association::orderBy('name')->get(), 'memberships' => $request->user()->memberships()->with('association')->get()]);
    }

    public function update(UpdateProfileRequest $request)
    {
        $request->user()->update($request->validated());

        return back();
    }

    public function join(Request $request, Association $association)
    {
        DB::transaction(function () use ($request, $association) {
            $user = User::lockForUpdate()->findOrFail($request->user()->id);
            $member = $association->members()->firstOrCreate(['user_id' => $user->id]);
            if (! $member->wasRecentlyCreated) {
                $member->transition(MembershipStatus::Pending, $user->id);
            } else {
                event(new MembershipStatusChanged($member->id, $user->id, 'pending'));
            }
        });

        return back();
    }

    public function leave(Request $request, AssociationMember $member)
    {
        abort_unless($member->user_id === $request->user()->id, 403);
        $member->transition(MembershipStatus::Left, $request->user()->id);

        return back();
    }
}
