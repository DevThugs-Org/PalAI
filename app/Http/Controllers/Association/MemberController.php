<?php

namespace App\Http\Controllers\Association;

use App\Domain\Membership\Enums\MembershipStatus;
use App\Http\Requests\Association\ManageMemberRequest;
use App\Models\Association;
use App\Models\AssociationMember;
use App\Notifications\ReviewDecision;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class MemberController
{
    public function index(Request $request)
    {
        $group = Association::findOrFail($request->user()->officerAssociationId());
        Gate::authorize('manage', $group);

        return view('association.members.index', ['items' => $group->members()->where('position', 'member')->with('user', 'association')->paginate(25)]);
    }

    public function update(ManageMemberRequest $request, AssociationMember $member)
    {
        Gate::authorize('manage', $member->association);
        abort_unless($member->position->value === 'member', 403);
        DB::transaction(function () use ($request, $member) {
            $member->transition(MembershipStatus::from($request->validated('status')), $request->user()->id);
            $member->user->notify(new ReviewDecision($member->association->name.' · '.__('common.status.'.$member->status->value, [], $member->user->locale)));
        });

        return back();
    }
}
