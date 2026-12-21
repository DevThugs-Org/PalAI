<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Membership\Enums\MembershipStatus;
use App\Http\Requests\Admin\StoreAssociationRequest;
use App\Http\Requests\Admin\StoreOfficerRequest;
use App\Models\Association;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\User;
use App\Services\SubscriptionBillingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AssociationController
{
    public function index()
    {
        return view('admin.associations.index', ['items' => Association::withCount('members')->paginate(15), 'payments' => Subscription::with('association')->whereIn('status', ['pending', 'active'])->paginate(15, ['*'], 'payments')]);
    }

    public function store(StoreAssociationRequest $request)
    {
        Association::firstOrCreate($request->safe()->only(['name', 'municipality', 'province']), $request->safe()->only('contact'));

        return back();
    }

    public function officer(StoreOfficerRequest $request, Association $association)
    {
        DB::transaction(function () use ($association, $request) {
            $user = User::create($request->validated());
            $user->assignRole(Role::whereName('association')->firstOrFail(), $request->user()->id);
            $association->members()->create(['user_id' => $user->id, 'position' => 'officer'])->transition(MembershipStatus::Active, $request->user()->id);
        });

        return back();
    }

    public function confirm(Request $request, Subscription $subscription, SubscriptionBillingService $billing)
    {
        $billing->activate($subscription, $request->user()->id);

        return back();
    }

    public function cancel(Request $request, Subscription $subscription, SubscriptionBillingService $billing)
    {
        $billing->cancel($subscription, $request->user()->id);

        return back();
    }
}
