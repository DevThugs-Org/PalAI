<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\FilterFarmersRequest;
use App\Http\Requests\Farmer\UpdateProfileRequest;
use App\Models\AssistanceApplication;
use App\Models\Association;
use App\Models\CropSeason;
use App\Models\Farm;
use App\Models\IncomeLossReport;
use App\Models\User;
use App\Services\AssociationMap;
use App\Services\AuditLogService;
use App\Services\EditVersion;
use Illuminate\Support\Facades\DB;

class FarmerController
{
    public function index(FilterFarmersRequest $request)
    {
        $filters = $request->validated();
        $query = User::whereHas('role', fn ($q) => $q->whereName('farmer'))
            ->addSelect(['farm_count' => Farm::selectRaw('count(*)')->whereColumn('farms.user_id', 'users.id')]);
        if ($request->filled('q')) {
            $term = '%'.strtr($filters['q'], ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            // Numbers are stored as +639..., so also accept the local form with spaces.
            $phone = preg_replace(['/[\s()-]+/', '/^0(?=9)/'], ['', '+63'], $filters['q']);
            $query->where(fn ($q) => $q->whereRaw("name LIKE ? ESCAPE '!'", [$term])
                ->orWhereRaw("email LIKE ? ESCAPE '!'", [$term])->orWhereRaw("phone LIKE ? ESCAPE '!'", [$term])
                ->when(preg_match('/^\+?\d{3,}$/', $phone), fn ($q) => $q->orWhere('phone', 'like', "%$phone%")));
        }
        $status = $filters['status'] ?? null;
        $association = $filters['association'] ?? null;
        if ($status === 'unassigned') {
            $query->whereDoesntHave('memberships', fn ($q) => $q->where('position', 'member')->where('status', 'active'));
            $status = null;
        }
        $match = fn ($q) => $q->where('position', 'member')->when($association, fn ($q) => $q->where('association_id', $association))
            ->when($status, fn ($q) => $q->where('status', $status));
        if ($association || $status) {
            $query->whereHas('memberships', $match);
        }
        $items = $query->with(['memberships' => fn ($q) => $match($q)->with('association')->orderByRaw("case when status='active' then 0 else 1 end")->latest('id')->limit(1)])
            ->orderBy('name')->orderBy('id')->paginate(25)->withQueryString();
        $associations = Association::withCount(['members' => fn ($q) => $q->where('position', 'member')->where('status', 'active')])->orderBy('name')->orderBy('id')->get();
        $points = $associations->filter->located()->map(fn ($a) => AssociationMap::point($a, route('admin.farmers.index', array_filter(['association' => $a->id] + $filters, 'filled'))))->values()->all();
        $groups = $associations->mapWithKeys(fn ($a) => [$a->id => "$a->name · $a->municipality, $a->province"])->all();

        $totals = ['' => User::whereHas('role', fn ($q) => $q->whereName('farmer'))->count()];
        foreach (['active', 'pending', 'suspended'] as $state) {
            $totals[$state] = User::whereHas('role', fn ($q) => $q->whereName('farmer'))
                ->whereHas('memberships', fn ($q) => $q->where('position', 'member')->where('status', $state))->count();
        }

        return view('admin.farmers.index', compact('items', 'groups', 'filters', 'points', 'totals'));
    }

    public function show(User $farmer)
    {
        abort_unless($farmer->role->name === 'farmer', 404);
        $memberships = $farmer->memberships()->where('position', 'member')->with('association')->latest('updated_at')->latest('id')->limit(10)->get();
        $active = $farmer->memberships()->where('status', 'active')->with('association')->first();
        $scope = Farm::where('user_id', $farmer->id);
        $farms = (clone $scope)->select('id', 'name', 'area_ha', 'status')->withCount('plots')->latest('id')->paginate(10)->withQueryString();
        $seasons = CropSeason::whereIn('farm_plot_id', DB::table('farm_plots')->select('id')->whereIn('farm_id', $scope->select('id')))
            ->withSum('harvests', 'quantity_kg')->withSum('expenses', 'amount_centavos')->latest('planted_on')->latest('id')->limit(10)->get();
        $activeSeasons = CropSeason::where('status', 'active')->whereIn('farm_plot_id', DB::table('farm_plots')->select('id')->whereIn('farm_id', Farm::where('user_id', $farmer->id)->select('id')))->count();
        $waiting = fn ($query) => $query->where('user_id', $farmer->id)->whereIn('status', ['submitted', 'under_review'])->count();
        $openCases = $waiting(AssistanceApplication::query()) + $waiting(IncomeLossReport::query());
        $applications = AssistanceApplication::where('user_id', $farmer->id)->where('status', '!=', 'draft')
            ->with('program:id,name')->latest('updated_at')->latest('id')->limit(10)->get(['id', 'status', 'assistance_program_id']);
        $losses = IncomeLossReport::where('user_id', $farmer->id)->where('status', '!=', 'draft')
            ->latest('updated_at')->latest('id')->limit(10)->get(['id', 'status', 'cause']);

        return view('admin.farmers.show', compact('farmer', 'memberships', 'active', 'farms', 'seasons', 'applications', 'losses', 'activeSeasons', 'openCases'));
    }

    public function update(UpdateProfileRequest $request, User $farmer)
    {
        abort_unless($farmer->role->name === 'farmer', 403);
        $changed = DB::transaction(function () use ($request, $farmer) {
            $item = User::lockForUpdate()->findOrFail($farmer->id);
            EditVersion::check($item, EditVersion::FARMER, $request->input('version'));

            return app(AuditLogService::class)->persist($item->fill($request->validated()), 'Farmer', EditVersion::FARMER);
        });

        return back()->with('success', __($changed ? 'admin.saved' : 'admin.unchanged'));
    }
}
