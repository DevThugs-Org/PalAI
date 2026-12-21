<?php

namespace App\Http\Controllers\Association;

use App\Http\Requests\Association\StoreSubscriptionRequest;
use App\Models\Association;
use App\Services\SubscriptionBillingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class SubscriptionController
{
    public function index(Request $request)
    {
        $group = Association::findOrFail($request->user()->officerAssociationId());
        Gate::authorize('manage', $group);

        return view('association.subscription.index', ['items' => $group->subscriptions()->latest()->paginate(20)]);
    }

    public function store(StoreSubscriptionRequest $request, SubscriptionBillingService $service)
    {
        $group = Association::findOrFail($request->user()->officerAssociationId());
        Gate::authorize('manage', $group);
        $service->request($group, $request->validated(), $request->user()->id);

        return back();
    }
}
