@extends('layouts.association')
@section('content')
<div class="ap-heading"><div><h1>{{ __('common.members') }}</h1><p>{{ __('portal.members_intro') }}</p></div></div>
<div class="ap-kpis ap-kpis-4">
<x-association.kpi icon="members" :label="__('portal.total_members')" :value="number_format($statuses->sum())" :href="route('association.members.index')"/>
<x-association.kpi icon="verified" :label="__('portal.active_members')" :value="number_format($statuses['active'] ?? 0)" :href="route('association.members.index', ['status'=>'active'])"/>
<x-association.kpi icon="pending" tone="amber" :label="__('portal.pending_members')" :value="number_format($statuses['pending'] ?? 0)" :href="route('association.members.index', ['status'=>'pending'])"/>
<x-association.kpi icon="sharing" tone="clay" :label="__('portal.sharing_members')" :value="number_format($sharing)" :hint="__('portal.of_active', ['total' => $statuses['active'] ?? 0])"/>
</div>
<section class="ap-panel ap-flush">
<form method="get" class="ap-filters">
<label>{{ __('common.search') }}<input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('portal.member_search') }}"></label>
<label>{{ __('portal.status') }}<select name="status"><option value="">{{ __('portal.all_statuses') }}</option>@foreach(['pending','active','rejected','suspended','left'] as $status)<option value="{{ $status }}" @selected(request('status')===$status)>{{ __('common.status.'.$status) }} ({{ $statuses[$status] ?? 0 }})</option>@endforeach</select></label>
<button>{{ __('portal.apply') }}</button>@if(request()->hasAny(['q','status']))<a class="ap-button ap-button-secondary" href="{{ route('association.members.index') }}">{{ __('portal.reset') }}</a>@endif
<span class="ap-results">{{ $items->total() }} {{ __('portal.results') }}</span>
</form>
<div class="ap-table-wrap">
<table class="ap-cards">
<thead><tr><th>{{ __('common.name') }}</th><th>{{ __('common.phone') }}</th><th>{{ __('portal.status') }}</th><th>{{ __('portal.joined') }}</th><th>{{ __('portal.sharing') }}</th><th>{{ __('portal.actions') }}</th></tr></thead>
<tbody>
@forelse($items as $member)<tr>
<td><div class="ap-person"><x-association.avatar :name="$member->user->name"/><span><a href="{{ route('association.members.show',$member) }}">{{ $member->user->name }}</a><small>#{{ $member->id }} &middot; {{ $member->user->email }}</small></span></div></td>
<td data-label="{{ __('common.phone') }}">{{ $member->user->phone ?? '—' }}</td>
<td data-label="{{ __('portal.status') }}"><x-association.status :value="$member->status->value"/></td>
<td data-label="{{ __('portal.joined') }}">{{ $member->joined_at?->format('M d, Y') ?? '—' }}</td>
<td data-label="{{ __('portal.sharing') }}"><x-association.sharing :member="$member"/></td>
<td><x-association.member-actions :member="$member"/></td>
</tr>
@empty<tr><td colspan="6"><x-association.empty icon="members">{{ __('portal.no_members') }}</x-association.empty></td></tr>@endforelse
</tbody>
</table>
</div>
</section>
<div class="ap-pagination">{{ $items->links() }}</div>
@endsection
