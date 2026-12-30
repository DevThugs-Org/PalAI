<?php

namespace App\Services;

use App\Domain\Billing\Enums\SubscriptionStatus;
use App\Domain\Farming\Enums\FarmStatus;
use App\Domain\Farming\Enums\SeasonStatus;
use App\Models\Association;
use App\Models\AssociationMember;
use App\Models\AuditLog;
use App\Models\CropSeason;
use App\Models\Expense;
use App\Models\Farm;
use App\Models\Harvest;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

class AssociationPortalService
{
    /** Marks a workspace of simulated records in associations.contact, so names can stay natural. */
    public const PROTOTYPE_MARK = 'Prototype workspace';

    /** Planning estimate only: planting date plus a typical rice duration. Farmers do not record this date. */
    public const ESTIMATED_CROP_DAYS = 115;

    public const MAP_LIMIT = 300;

    public function __construct(private readonly AssociationMapService $map) {}

    public static function isPrototype(Association $group): bool
    {
        return str_starts_with($group->name, '[DEMO]') || str_starts_with((string) $group->contact, self::PROTOTYPE_MARK);
    }

    /** Wet: planted 16 March to 15 September. Dry: the rest of the year. */
    public static function cropping(CropSeason $season): string
    {
        $planted = $season->planted_on;
        $day = $planted->format('md');
        if ($day >= '0316' && $day <= '0915') {
            return __('portal.wet_season', ['year' => $planted->year]);
        }
        $start = $day < '0316' ? $planted->year - 1 : $planted->year;

        return __('portal.dry_season', ['year' => $start.'–'.substr((string) ($start + 1), 2)]);
    }

    /** Planting dates covered by a season key such as wet-2026, matching cropping(). */
    public static function seasonRange(string $key): array
    {
        [$kind, $year] = explode('-', $key);

        return $kind === 'wet' ? ["{$year}-03-16", "{$year}-09-15"] : ["{$year}-09-16", ($year + 1).'-03-15'];
    }

    /** Seasons with shared records, newest first, as key => label. */
    public function seasonOptions(User $user): array
    {
        return $this->sharedSeasons($user)->orderByDesc('planted_on')->get(['id', 'planted_on'])->mapWithKeys(function (CropSeason $season) {
            $day = $season->planted_on->format('md');
            $wet = $day >= '0316' && $day <= '0915';

            return [($wet ? 'wet-' : 'dry-').($season->planted_on->year - ($day < '0316' ? 1 : 0)) => self::cropping($season)];
        })->all();
    }

    public static function estimatedHarvest(CropSeason $season): Carbon
    {
        return $season->planted_on->copy()->addDays(self::ESTIMATED_CROP_DAYS);
    }

    /**
     * The only source of map data sent to the browser. Withheld locations are dropped here,
     * and crop seasons are added only for members who permit sharing.
     *
     * @param  array<int, float>|null  $harvests  recorded kg by farm, for premium report pages only
     */
    public function mapFeatures(User $user, Collection $farms, bool $withPlots = false, ?array $harvests = null): array
    {
        $sharing = $this->sharingUserIds($user);
        $farms = $farms->filter(fn (Farm $farm) => $this->locationVisible($farm, $sharing));
        $farms->loadMissing('user');
        $farms->loadCount('plots');
        $farms->filter(fn (Farm $farm) => in_array($farm->user_id, $sharing, true))->loadMissing('plots.seasons');
        $features = [];
        foreach ($farms as $farm) {
            $geometry = $this->map->geometry($farm->boundary, $farm->latitude, $farm->longitude);
            if ($geometry === null) {
                continue;
            }
            $area = $this->map->area($farm->boundary);
            $season = __('portal.season_private');
            $estimate = null;
            if (in_array($farm->user_id, $sharing, true)) {
                $active = $farm->plots->flatMap->seasons->where('status', SeasonStatus::Active);
                $estimate = $active->isEmpty() ? null : self::estimatedHarvest($active->sortBy('planted_on')->first())->translatedFormat('M d, Y');
                $season = $active->isEmpty() ? __('portal.no_active_season') : $active->map(fn ($s) => $s->variety.', '.self::cropping($s))->unique()->implode('; ');
            }
            $features[] = ['type' => 'Feature', 'geometry' => $geometry, 'properties' => [
                'kind' => 'farm', 'id' => $farm->id, 'name' => $farm->name, 'member' => $farm->user->name,
                'status' => $farm->status->value, 'statusLabel' => __('farming.'.$farm->status->value),
                'declared' => number_format($farm->area_ha, 2).' ha',
                'computed' => $area === null ? __('portal.not_recorded') : number_format($area, 2).' ha',
                'plots' => $farm->plots_count, 'season' => $season, 'estimate' => $estimate, 'url' => route('association.farms.show', $farm),
            ] + ($harvests === null ? [] : ['harvest' => number_format($harvests[$farm->id] ?? 0).' kg'])];
            foreach ($withPlots ? $farm->plots : [] as $plot) {
                if ($shape = $this->map->geometry($plot->boundary, null, null)) {
                    $features[] = ['type' => 'Feature', 'geometry' => $shape, 'properties' => ['kind' => 'plot', 'name' => $plot->name]];
                }
            }
        }

        return $features;
    }

    /** Farms counted in the production report, with recorded harvest for the chosen dates. */
    public function reportMap(User $user, array $filters = []): array
    {
        Gate::authorize('premium', Association::findOrFail($user->officerAssociationId()));
        $farms = $this->sharedFarms($user)->latest('id')->limit(self::MAP_LIMIT)->get();
        $harvests = Harvest::join('crop_seasons', 'crop_seasons.id', '=', 'harvests.crop_season_id')
            ->join('farm_plots', 'farm_plots.id', '=', 'crop_seasons.farm_plot_id')->whereIn('farm_plots.farm_id', $farms->modelKeys())
            ->when($filters['from'] ?? null, fn ($q, $date) => $q->whereDate('harvested_on', '>=', $date))
            ->when($filters['to'] ?? null, fn ($q, $date) => $q->whereDate('harvested_on', '<=', $date))
            ->toBase()->selectRaw('farm_plots.farm_id, sum(harvests.quantity_kg) as total')->groupBy('farm_plots.farm_id')->pluck('total', 'farm_id')->all();

        return ['farms' => $farms, 'features' => $this->mapFeatures($user, $farms, false, $harvests)];
    }

    public function sharedFarms(User $user): Builder
    {
        return Farm::visibleTo($user)->whereIn('user_id', AssociationMember::query()
            ->select('user_id')->where('association_id', $user->officerAssociationId())
            ->where('position', 'member')->where('status', 'active')->whereNotNull('records_shared_at'));
    }

    public function sharedSeasons(User $user): Builder
    {
        return CropSeason::whereHas('farmPlot', fn ($q) => $q->whereIn('farm_id', $this->sharedFarms($user)->select('id')));
    }

    public function dashboard(User $user): array
    {
        $group = Association::findOrFail($user->officerAssociationId());
        $members = $group->members()->where('position', 'member');
        $farms = Farm::visibleTo($user);
        $counts = $this->counts($user, $group);
        $seasons = $this->sharedSeasons($user);
        // Resolve audit subjects against the current association; never use actor alone.
        $activity = AuditLog::where(function ($q) use ($group, $members, $farms) {
            $q->where(fn ($q) => $q->where('subject_type', 'Association')->where('subject_id', $group->id))
                ->orWhere(fn ($q) => $q->where('subject_type', 'AssociationMember')->whereIn('subject_id', (clone $members)->select('id')))
                ->orWhere(fn ($q) => $q->where('subject_type', 'Farm')->whereIn('subject_id', (clone $farms)->select('id')))
                ->orWhere(fn ($q) => $q->where('subject_type', 'Subscription')->whereIn('subject_id', $group->subscriptions()->select('id')));
        })->latest('id')->limit(8)->get();

        $sharing = $this->sharingUserIds($user);
        $farmsByStatus = $this->farmsByStatus($user);
        $mapFarms = (clone $farms)->with('user')->latest('id')->limit(self::MAP_LIMIT)->get()->filter(fn ($farm) => $this->locationVisible($farm, $sharing));
        $subscribed = $group->subscribed();
        $finance = $subscribed ? $this->report($user, []) : null;

        return compact('group', 'counts', 'farmsByStatus', 'mapFarms', 'subscribed') + [
            'mapFeatures' => $this->mapFeatures($user, $mapFarms),
            'activity' => $this->describeActivity($activity),
            'subscription' => $this->subscription($group),
            'production' => $subscribed ? $this->monthly($user) : null,
            'seasonsByStatus' => (clone $seasons)->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status')->all(),
            'finance' => $finance,
            'harvestKg' => $finance['harvest_kg'] ?? null,
            'expenses' => $subscribed ? $this->breakdown($user)['expenses'] : null,
            'growing' => CropSeason::whereIn('crop_seasons.id', (clone $seasons)->where('status', 'active')->select('id'))
                ->join('farm_plots', 'farm_plots.id', '=', 'crop_seasons.farm_plot_id')->toBase()
                ->selectRaw('crop_seasons.variety as label, sum(farm_plots.area_ha) as total')->groupBy('crop_seasons.variety')->orderByDesc('total')->limit(5)->get(),
            'upcoming' => (clone $seasons)->where('status', 'active')->with('farmPlot.farm.user')->orderBy('planted_on')->limit(5)->get(),
            'sharingMembers' => (clone $members)->where('status', 'active')->whereNotNull('records_shared_at')->count(),
        ];
    }

    /** Counts available to every active officer, with or without a subscription. */
    public function counts(User $user, Association $group): array
    {
        $members = $group->members()->where('position', 'member');
        $farms = Farm::visibleTo($user);

        return [
            'active_members' => (clone $members)->where('status', 'active')->count(),
            'pending_members' => (clone $members)->where('status', 'pending')->count(),
            'registered_farms' => (clone $farms)->count(),
            'review_farms' => (clone $farms)->where('status', 'submitted')->count(),
            'verified_farms' => (clone $farms)->where('status', 'verified')->count(),
            'declared_area' => (clone $farms)->sum('area_ha'),
        ];
    }

    public function farmsByStatus(User $user): array
    {
        $found = Farm::visibleTo($user)->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return collect(['verified', 'submitted', 'returned', 'draft'])->mapWithKeys(fn ($status) => [$status => (int) ($found[$status] ?? 0)])->all();
    }

    /** Members of the officer's own association who currently permit record sharing. */
    public function sharingUserIds(User $user): array
    {
        return AssociationMember::where('association_id', $user->officerAssociationId())
            ->where('position', 'member')->where('status', 'active')->whereNotNull('records_shared_at')->pluck('user_id')->all();
    }

    /**
     * Submitting a farm asks officers to check its location. An unsubmitted draft has not
     * been offered for review, so its location needs the farmer's sharing permission.
     */
    public function locationVisible(Farm $farm, array $sharingUserIds): bool
    {
        return $farm->status !== FarmStatus::Draft || in_array($farm->user_id, $sharingUserIds, true);
    }

    /** Presentation state of the most relevant period. Entitlement stays with Association::subscribed(). */
    public function subscription(Association $group): array
    {
        $periods = $group->subscriptions()->latest('starts_on')->latest('id')->get();
        foreach (['active', 'scheduled', 'pending', 'expired', 'cancelled'] as $state) {
            if ($period = $periods->first(fn ($period) => self::periodState($period) === $state)) {
                return ['state' => $state, 'period' => $period, 'days' => $state === 'active' ? (int) today()->diffInDays($period->ends_on) : null];
            }
        }

        return ['state' => 'none', 'period' => null, 'days' => null];
    }

    public static function periodState(Subscription $period): string
    {
        if ($period->status !== SubscriptionStatus::Active) {
            return $period->status->value;
        }

        // The nightly job may not have expired the row yet; never show a lapsed period as active.
        return match (true) {
            $period->ends_on->lt(today()) => 'expired',
            $period->starts_on->gt(today()) => 'scheduled',
            default => 'active',
        };
    }

    /** Recorded harvest and expenses per month from consenting members. */
    public function monthly(User $user, array $filters = []): array
    {
        Gate::authorize('premium', Association::findOrFail($user->officerAssociationId()));
        $end = isset($filters['to']) ? Carbon::parse($filters['to']) : today();
        $first = $end->copy()->startOfMonth();
        $start = isset($filters['from']) ? Carbon::parse($filters['from']) : $first->copy()->subMonths(11);
        if ($start->lt($first->copy()->subMonths(23))) {
            $start = $first->copy()->subMonths(23);
        }
        $months = [];
        for ($month = $start->copy()->startOfMonth(); $month->lte($end); $month->addMonth()) {
            $months[$month->format('Y-m')] = ['month' => $month->copy(), 'kg' => 0.0, 'value' => 0, 'cost' => 0];
        }
        $seasons = $this->sharedSeasons($user)->select('id');
        foreach (Harvest::whereIn('crop_season_id', $seasons)->whereDate('harvested_on', '>=', $start)->whereDate('harvested_on', '<=', $end)->select(['harvested_on', 'quantity_kg', 'price_per_kg_centavos'])->toBase()->cursor() as $row) {
            $key = substr($row->harvested_on, 0, 7);
            $months[$key]['kg'] += $row->quantity_kg;
            $months[$key]['value'] += $row->quantity_kg * $row->price_per_kg_centavos / 100;
        }
        foreach (Expense::whereIn('crop_season_id', $seasons)->whereDate('spent_on', '>=', $start)->whereDate('spent_on', '<=', $end)->select(['spent_on', 'amount_centavos'])->toBase()->cursor() as $row) {
            $months[substr($row->spent_on, 0, 7)]['cost'] += $row->amount_centavos / 100;
        }

        return array_values($months);
    }

    public function breakdown(User $user, array $filters = []): array
    {
        Gate::authorize('premium', Association::findOrFail($user->officerAssociationId()));
        $seasons = $this->sharedSeasons($user)->select('id');
        $between = fn ($column) => fn ($query) => $query
            ->when($filters['from'] ?? null, fn ($q, $date) => $q->whereDate($column, '>=', $date))
            ->when($filters['to'] ?? null, fn ($q, $date) => $q->whereDate($column, '<=', $date));

        return [
            'varieties' => Harvest::whereIn('crop_season_id', $seasons)->tap($between('harvested_on'))
                ->join('crop_seasons', 'crop_seasons.id', '=', 'harvests.crop_season_id')->toBase()
                ->selectRaw('crop_seasons.variety as label, sum(harvests.quantity_kg) as total')->groupBy('crop_seasons.variety')->orderByDesc('total')->limit(8)->get(),
            'expenses' => Expense::whereIn('crop_season_id', $seasons)->tap($between('spent_on'))->toBase()
                ->selectRaw('category as label, sum(amount_centavos) as total')->groupBy('category')->orderByDesc('total')->get(),
        ];
    }

    /** Latest recorded harvests from members who permit sharing. */
    public function harvests(User $user, array $filters = []): Collection
    {
        Gate::authorize('premium', Association::findOrFail($user->officerAssociationId()));

        return Harvest::whereIn('crop_season_id', $this->sharedSeasons($user)->select('id'))
            ->when($filters['from'] ?? null, fn ($q, $date) => $q->whereDate('harvested_on', '>=', $date))
            ->when($filters['to'] ?? null, fn ($q, $date) => $q->whereDate('harvested_on', '<=', $date))
            ->with('cropSeason.farmPlot.farm.user')->latest('harvested_on')->latest('id')->limit(10)->get();
    }

    private function describeActivity(Collection $activity): Collection
    {
        $ids = fn ($type) => $activity->where('subject_type', $type)->pluck('subject_id');
        $members = AssociationMember::with('user')->findMany($ids('AssociationMember'))->keyBy('id');
        $farms = Farm::findMany($ids('Farm'))->keyBy('id');

        return $activity->each(function ($entry) use ($members, $farms) {
            $entry->subjectLabel = match ($entry->subject_type) {
                'AssociationMember' => $members->get($entry->subject_id)?->user->name,
                'Farm' => $farms->get($entry->subject_id)?->name,
                default => null,
            };
            $state = $entry->context['state'] ?? null;
            $entry->stateLabel = $state ? __($entry->subject_type === 'Farm' ? 'farming.'.$state : 'common.status.'.$state) : null;
        });
    }

    public function report(User $user, array $filters): array
    {
        $group = Association::findOrFail($user->officerAssociationId());
        Gate::authorize('premium', $group);
        $farms = Farm::visibleTo($user);
        $seasons = $this->sharedSeasons($user);
        $harvests = Harvest::whereIn('crop_season_id', (clone $seasons)->select('id'))
            ->when($filters['from'] ?? null, fn ($q, $date) => $q->whereDate('harvested_on', '>=', $date))
            ->when($filters['to'] ?? null, fn ($q, $date) => $q->whereDate('harvested_on', '<=', $date));
        $expenses = Expense::whereIn('crop_season_id', (clone $seasons)->select('id'))
            ->when($filters['from'] ?? null, fn ($q, $date) => $q->whereDate('spent_on', '>=', $date))
            ->when($filters['to'] ?? null, fn ($q, $date) => $q->whereDate('spent_on', '<=', $date));
        $revenue = (clone $harvests)->selectRaw('COALESCE(SUM(quantity_kg * price_per_kg_centavos), 0) as total')->value('total');
        $cost = $expenses->sum('amount_centavos');

        return [
            'active_members' => $group->members()->where('position', 'member')->where('status', 'active')->count(),
            'registered_farms' => (clone $farms)->count(),
            'declared_area' => (clone $farms)->sum('area_ha'),
            'verified_farms' => (clone $farms)->where('status', 'verified')->count(),
            'harvest_kg' => (clone $harvests)->sum('quantity_kg'),
            'revenue' => $revenue / 100,
            'cost' => $cost / 100,
            'net' => ($revenue - $cost) / 100,
            'sharing_members' => $group->members()->where('position', 'member')->where('status', 'active')->whereNotNull('records_shared_at')->count(),
        ];
    }

    public function farmSnapshot(Farm $farm): string
    {
        return hash('sha256', json_encode([
            $farm->only(['id', 'name', 'area_ha', 'latitude', 'longitude', 'boundary', 'status', 'updated_at']),
            $farm->plots()->orderBy('id')->get()->map->only(['id', 'name', 'area_ha', 'boundary', 'updated_at'])->all(),
        ], JSON_THROW_ON_ERROR));
    }
}
