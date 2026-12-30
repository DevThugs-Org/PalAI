<?php

namespace App\Http\Controllers\Association;

use App\Domain\Farming\Enums\FarmStatus;
use App\Domain\Farming\Rules\PlotAreaRule;
use App\Domain\Farming\ValueObjects\Area;
use App\Http\Requests\Association\PortalFilterRequest;
use App\Http\Requests\Association\ReviewFarmRequest;
use App\Models\Farm;
use App\Notifications\ReviewDecision;
use App\Services\AssociationMapService;
use App\Services\AssociationPortalService;
use App\Services\GeoService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class FarmReviewController
{
    public function index(PortalFilterRequest $request, AssociationPortalService $portal, AssociationMapService $map)
    {
        $user = $request->user();
        $sharing = $portal->sharingUserIds($user);
        $query = Farm::visibleTo($user)->with('user', 'plots')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->validated('status')))
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', '%'.$request->validated('q').'%')
                ->orWhereHas('user', fn ($q) => $q->where('name', 'like', '%'.$request->validated('q').'%'))))
            ->when($request->filled('member'), fn ($q) => $q->where('user_id', $request->integer('member')))
            ->latest('id');
        $mapFarms = (clone $query)->limit(AssociationPortalService::MAP_LIMIT)->get()->filter(fn ($farm) => $portal->locationVisible($farm, $sharing));
        $farms = $query->paginate(12)->withQueryString();
        // Crop seasons are farming records: load them only for members who permit sharing.
        $farms->getCollection()->filter(fn ($farm) => in_array($farm->user_id, $sharing, true))->load('plots.seasons');
        $located = $farms->getCollection()->filter(fn ($farm) => $portal->locationVisible($farm, $sharing))->modelKeys();

        $areas = Farm::visibleTo($user)->select(['id', 'user_id', 'status', 'boundary'])->cursor()
            ->reduce(function (array $totals, Farm $farm) use ($portal, $sharing, $map) {
                $area = $portal->locationVisible($farm, $sharing) ? $map->area($farm->boundary) : null;
                if ($area !== null) {
                    $totals['sum'] += $area;
                    $totals['count']++;
                }

                return $totals;
            }, ['sum' => 0.0, 'count' => 0]);

        return view('association.farms.index', compact('farms', 'mapFarms', 'sharing', 'located') + [
            'list' => $request->validated('view') === 'list',
            'mapFeatures' => $portal->mapFeatures($user, $mapFarms),
            'cardAreas' => $farms->getCollection()->whereIn('id', $located)->mapWithKeys(fn ($farm) => [$farm->id => $map->area($farm->boundary)]),
            'statuses' => $portal->farmsByStatus($user),
            'queue' => Farm::visibleTo($user)->with('user')->where('status', 'submitted')->oldest('updated_at')->limit(4)->get(),
            'declaredArea' => Farm::visibleTo($user)->sum('area_ha'),
            'computedArea' => $areas['sum'],
            'mappedFarms' => $areas['count'],
        ]);
    }

    public function show(Farm $farm, AssociationPortalService $portal, AssociationMapService $map)
    {
        Gate::authorize('view', $farm);
        $sharing = $portal->sharingUserIds(auth()->user());
        $showSeasons = in_array($farm->user_id, $sharing, true);
        $showLocation = $portal->locationVisible($farm, $sharing);
        $farm->load($showSeasons ? ['user', 'plots.seasons'] : ['user', 'plots']);

        return view('association.farms.show', compact('farm', 'showSeasons', 'showLocation') + [
            'mapFeatures' => $portal->mapFeatures(auth()->user(), $farm->newCollection([$farm]), true),
            'snapshot' => $portal->farmSnapshot($farm),
            'computedArea' => $showLocation ? $map->area($farm->boundary) : null,
            'plotAreas' => $showLocation ? $farm->plots->mapWithKeys(fn ($plot) => [$plot->id => $map->area($plot->boundary)]) : collect(),
        ]);
    }

    public function review(ReviewFarmRequest $request, Farm $farm, AssociationPortalService $portal, GeoService $geo)
    {
        Gate::authorize('review', $farm);
        DB::transaction(function () use ($request, $farm, $portal, $geo) {
            $current = Farm::lockForUpdate()->findOrFail($farm->id);
            if (! hash_equals($portal->farmSnapshot($current), $request->validated('snapshot'))) {
                throw ValidationException::withMessages(['snapshot' => __('portal.stale')]);
            }
            if ($request->enum('status', FarmStatus::class) === FarmStatus::Verified) {
                $boundaries = collect([$current->boundary])->concat($current->plots->pluck('boundary'));
                if ($boundaries->contains(fn ($boundary) => $boundary !== null && (! is_array($boundary) || app(AssociationMapService::class)->area($boundary) === null))) {
                    throw ValidationException::withMessages(['boundary' => __('portal.invalid_geometry')]);
                }
                $geo->check($current->boundary, $current->plots->pluck('boundary'));
                abort_unless(PlotAreaRule::fits(new Area($current->area_ha), $current->plots->pluck('area_ha')), 422);
            }
            $current->review($request->enum('status', FarmStatus::class), $request->user(), $request->validated('review_note'));
            $current->user->notify(new ReviewDecision($current->name.' - '.__('farming.'.$current->status->value, [], $current->user->locale).' '.$current->review_note));
        });

        return back()->with('status', __('portal.saved'));
    }
}
