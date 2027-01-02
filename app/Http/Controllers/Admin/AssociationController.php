<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Membership\Enums\MembershipStatus;
use App\Http\Requests\Admin\FilterAssociationsRequest;
use App\Http\Requests\Admin\StoreAssociationRequest;
use App\Http\Requests\Admin\StoreOfficerRequest;
use App\Http\Requests\Admin\UpdateAssociationRequest;
use App\Models\Association;
use App\Models\Farm;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\User;
use App\Services\AgriculturalMonitoringService;
use App\Services\AssociationMap;
use App\Services\AuditLogService;
use App\Services\EditVersion;
use App\Services\ListReturn;
use App\Services\SubscriptionBillingService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssociationController
{
    public function index(FilterAssociationsRequest $request)
    {
        $filters = $request->validated();
        $query = Association::query();
        if ($request->filled('q')) {
            $term = '%'.strtr($filters['q'], ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $query->where(fn ($q) => $q->whereRaw("name LIKE ? ESCAPE '!'", [$term])->orWhereRaw("municipality LIKE ? ESCAPE '!'", [$term])
                ->orWhereRaw("address LIKE ? ESCAPE '!'", [$term]));
        }
        if ($request->filled('province')) {
            $query->where('province', $filters['province']);
        }
        $provinces = Association::distinct()->orderBy('province')->pluck('province', 'province')->all();
        $query->withCount(['members' => fn ($q) => $q->where('position', 'member')->where('status', 'active')])->orderBy('name')->orderBy('id');
        $places = (clone $query)->whereNotNull('latitude')->whereNotNull('longitude')->get();
        $items = $query->withMax(['subscriptions as payment_id' => fn ($q) => $q->whereIn('status', ['active', 'pending'])], 'id')->paginate(24)->withQueryString();
        $references = Subscription::whereIn('id', $items->pluck('payment_id'))->pluck('payment_reference', 'id');

        $back = ListReturn::carry($filters, $items->currentPage());
        $points = $places->map(fn ($item) => AssociationMap::point($item, route('admin.associations.show', ['association' => $item] + $back)))->all();

        return view('admin.associations.index', compact('items', 'references', 'filters', 'provinces', 'back', 'points'));
    }

    public function create()
    {
        return view('admin.associations.form', ['association' => new Association]);
    }

    public function edit(Association $association)
    {
        return view('admin.associations.form', compact('association'));
    }

    public function show(Association $association, AgriculturalMonitoringService $monitoring)
    {
        $members = $association->members()->where('position', 'member');
        // Farming figures count active members only.
        $scope = ['association' => $association->id];
        $current = $monitoring->currentStatus($scope);
        $varieties = $monitoring->activeVarieties($scope);
        $harvest = $monitoring->harvestByMonth($scope, today()->startOfMonth()->subMonthsNoOverflow(11), today());
        $person = fn ($q) => $q->select('id', 'name', 'email', 'phone')->addSelect(['farm_count' => Farm::selectRaw('count(*)')->whereColumn('farms.user_id', 'users.id')]);
        $association->loadCount(['members' => fn ($q) => $q->where('position', 'member')->where('status', 'active')]);
        $groups = [];
        foreach (['active' => ['active'], 'pending' => ['pending'], 'others' => ['suspended', 'left', 'rejected'], 'officers' => []] as $key => $states) {
            $query = $states ? (clone $members)->whereIn('status', $states) : $association->members()->where('position', 'officer');
            $groups[$key] = $query->with(['user' => $person])->latest('id')->paginate(15, ['*'], $key)->withQueryString()->fragment($key);
        }
        $subscribed = $association->subscriptions()->where('status', 'active')->whereDate('starts_on', '<=', today())->whereDate('ends_on', '>=', today())->exists();

        return view('admin.associations.show', compact('association', 'groups', 'current', 'varieties', 'harvest', 'subscribed'));
    }

    public function store(StoreAssociationRequest $request)
    {
        return $this->save($request, new Association);
    }

    public function update(UpdateAssociationRequest $request, Association $association)
    {
        return $this->save($request, $association);
    }

    private function save(StoreAssociationRequest $request, Association $association)
    {
        $duplicate = fn () => ValidationException::withMessages(['name' => __('admin.duplicate')]);
        try {
            [$item,$changed] = DB::transaction(function () use ($request, $association, $duplicate) {
                $item = $association->exists ? Association::lockForUpdate()->findOrFail($association->id) : $association;
                if ($item->exists) {
                    EditVersion::check($item, EditVersion::ASSOCIATION, $request->input('version'));
                }
                if (Association::where($request->safe()->only(['name', 'municipality', 'province']))->when($item->exists, fn ($q) => $q->whereKeyNot($item->id))->exists()) {
                    throw $duplicate();
                }
                $changed = app(AuditLogService::class)->persist($this->place($item->fill($request->validated())), 'Association', EditVersion::ASSOCIATION);

                return [$item, $changed];
            });
        } catch (UniqueConstraintViolationException) {
            throw $duplicate();
        }

        return to_route('admin.associations.show', $item)->with('success', __($changed ? 'admin.saved' : 'admin.unchanged'));
    }

    /** A pin set by an administrator is exact. Removing it clears that. */
    private function place(Association $item): Association
    {
        if ($item->isDirty(['latitude', 'longitude'])) {
            $item->location_confirmed = $item->located();
        }

        return $item;
    }

    public function officer(StoreOfficerRequest $request, Association $association)
    {
        DB::transaction(function () use ($association, $request) {
            $user = User::create($request->validated());
            $user->assignRole(Role::whereName('association')->firstOrFail(), $request->user()->id);
            $association->members()->create(['user_id' => $user->id, 'position' => 'officer'])->transition(MembershipStatus::Active, $request->user()->id);
        });

        return back()->with('success', __('admin.saved'));
    }

    public function confirm(Request $request, Subscription $subscription, SubscriptionBillingService $billing)
    {
        $billing->activate($subscription, $request->user()->id);

        return back()->with('success', __('admin.saved'));
    }

    public function cancel(Request $request, Subscription $subscription, SubscriptionBillingService $billing)
    {
        $billing->cancel($subscription, $request->user()->id);

        return back()->with('success', __('admin.saved'));
    }
}
