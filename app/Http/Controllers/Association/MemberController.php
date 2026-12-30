<?php

namespace App\Http\Controllers\Association;

use App\Domain\Membership\Enums\MembershipStatus;
use App\Http\Requests\Association\ManageMemberRequest;
use App\Http\Requests\Association\PortalFilterRequest;
use App\Models\Association;
use App\Models\AssociationMember;
use App\Models\Farm;
use App\Notifications\ReviewDecision;
use App\Services\AssociationMapService;
use App\Services\AssociationPortalService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class MemberController
{
    public function index(PortalFilterRequest $request)
    {
        $group = Association::findOrFail($request->user()->officerAssociationId());
        Gate::authorize('manage', $group);

        $items = $group->members()->where('position', 'member')->with('user', 'association')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->validated('status')))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = $request->validated('q');
                $q->where(fn ($q) => $q->where('id', ctype_digit($term) ? (int) $term : 0)
                    ->orWhereHas('user', fn ($q) => $q->where('name', 'like', '%'.$term.'%')->orWhere('email', 'like', '%'.$term.'%')->orWhere('phone', 'like', '%'.$term.'%')));
            })->latest('id')->paginate(15)->withQueryString();

        $statuses = $group->members()->where('position', 'member')->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $sharing = $group->members()->where('position', 'member')->where('status', 'active')->whereNotNull('records_shared_at')->count();

        return view('association.members.index', compact('items', 'statuses', 'sharing'));
    }

    public function show(AssociationMember $member, AssociationPortalService $portal, AssociationMapService $map)
    {
        Gate::authorize('manage', $member->association);
        abort_unless($member->position->value === 'member', 403);
        $member->load('user', 'association');
        $user = auth()->user();
        $sharing = $portal->sharingUserIds($user);
        $shares = in_array($member->user_id, $sharing, true);
        $farms = Farm::visibleTo($user)->where('user_id', $member->user_id)->with($shares ? ['user', 'plots.seasons'] : ['user', 'plots'])->get();
        $located = $farms->filter(fn ($farm) => $portal->locationVisible($farm, $sharing));

        return view('association.members.show', compact('member', 'farms', 'shares') + [
            'located' => $located->modelKeys(),
            'areas' => $located->mapWithKeys(fn ($farm) => [$farm->id => $map->area($farm->boundary)]),
            'mapFarms' => $located,
            'mapFeatures' => $portal->mapFeatures($user, $located),
        ]);
    }

    public function update(ManageMemberRequest $request, AssociationMember $member)
    {
        Gate::authorize('manage', $member->association);
        abort_unless($member->position->value === 'member', 403);
        DB::transaction(function () use ($request, $member) {
            $member->transition(MembershipStatus::from($request->validated('status')), $request->user()->id);
            $member->user->notify(new ReviewDecision($member->association->name.' · '.__('common.status.'.$member->status->value, [], $member->user->locale)));
        });

        return back()->with('status', __('portal.saved'));
    }
}
