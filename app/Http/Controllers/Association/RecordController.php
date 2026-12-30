<?php

namespace App\Http\Controllers\Association;

use App\Http\Requests\Association\PortalFilterRequest;
use App\Services\AssociationPortalService;

class RecordController
{
    public function index(PortalFilterRequest $request, AssociationPortalService $portal)
    {
        $user = $request->user();
        $matching = fn ($q) => $q
            ->when($request->filled('season_status'), fn ($q) => $q->where('status', $request->validated('season_status')))
            ->when($request->filled('season'), function ($q) use ($request) {
                [$from, $to] = AssociationPortalService::seasonRange($request->validated('season'));
                $q->whereDate('planted_on', '>=', $from)->whereDate('planted_on', '<=', $to);
            });
        $filtered = $request->filled('season') || $request->filled('season_status');
        $farms = $portal->sharedFarms($user)
            ->when($request->filled('farm'), fn ($q) => $q->whereKey($request->integer('farm')))
            ->when($filtered, fn ($q) => $q->whereHas('plots.seasons', $matching))
            ->when($request->filled('member'), fn ($q) => $q->where('user_id', $request->integer('member')))
            ->with(['user', 'plots.seasons' => $matching, 'plots.seasons.activities.inputs', 'plots.seasons.expenses', 'plots.seasons.harvests'])
            ->latest('id')->paginate(8)->withQueryString();

        return view('association.records.index', compact('farms') + [
            'farmOptions' => $portal->sharedFarms($user)->orderBy('name')->pluck('name', 'id'),
            'seasonOptions' => $portal->seasonOptions($user),
        ]);
    }
}
