@extends('layouts.association')
@section('content')
<div class="ap-heading"><div><h1>{{ __('common.subscription') }}</h1><p>{{ __('portal.subscription_intro') }}</p></div></div>
<div class="ap-two ap-even">
<section class="ap-panel"><h2>{{ __('portal.current_status') }}</h2><x-association.subscription-card :subscription="$subscription" :link="false"/>
<h3 class="ap-sub-title">{{ __('portal.active_unlocks') }}</h3>
<ul class="ap-checks">@foreach(['unlock_production' => 'harvest', 'unlock_finance' => 'money', 'unlock_export' => 'download', 'unlock_announcements' => 'announcements'] as $item => $icon)<li><x-association.icon :name="$icon"/>{{ __('portal.'.$item) }}</li>@endforeach</ul></section>
<section class="ap-panel ap-plan-card"><span class="ap-badge">{{ __('portal.proposed') }}</span><h2>Digital Farm Twin</h2>
<p class="ap-price"><strong>₱99</strong> {{ __('portal.per_hectare') }}</p>
<ul class="ap-checks">@foreach(['plan_reports' => 'reports', 'unlock_announcements' => 'announcements', 'plan_consent' => 'lock'] as $item => $icon)<li><x-association.icon :name="$icon"/>{{ __('portal.'.$item) }}</li>@endforeach</ul>
<p class="ap-caption">{{ __('portal.provisional_price') }}</p></section>
</div>
<section class="ap-panel">
<h2>{{ __('portal.request_period') }}</h2>
<form class="ap-form" data-confirm="{{ __('portal.confirm_subscription') }}" method="post" action="{{route('association.subscription.store')}}">@csrf
<label class="ap-wide">{{__('billing.plan')}}<input name="plan" type="text" value="{{ old('plan') }}" maxlength="100" placeholder="{{ __('portal.plan_hint') }}" required></label>
<label>{{__('billing.starts_on')}}<input name="starts_on" type="date" value="{{ old('starts_on') }}" required></label>
<label>{{__('billing.ends_on')}}<input name="ends_on" type="date" value="{{ old('ends_on') }}" min="{{ today()->toDateString() }}" required></label>
<label>{{ __('portal.amount_pesos') }}<span class="ap-money"><i>₱</i><input name="price_pesos" type="number" inputmode="decimal" min="0.01" step="0.01" value="{{ old('price_pesos') }}" required></span></label>
<label>{{__('billing.payment_reference')}}<input name="payment_reference" type="text" value="{{ old('payment_reference') }}" maxlength="150" required></label>
<div class="ap-wide ap-form-foot"><button>{{ __('portal.submit_request') }}</button><small>{{ __('portal.request_note') }}</small></div>
</form>
</section>
<section class="ap-panel">
<h2>{{ __('portal.period_history') }}</h2>
<div class="ap-table-wrap"><table class="ap-cards">
<thead><tr><th>{{ __('billing.plan') }}</th><th>{{ __('portal.period') }}</th><th class="ap-num">{{ __('portal.amount') }}</th><th>{{ __('billing.payment_reference') }}</th><th>{{ __('portal.status') }}</th></tr></thead>
<tbody>@forelse($items as $period)<tr>
<td><b>{{ $period->plan }}</b><small>{{ __('portal.requested') }} {{ $period->created_at->format('M d, Y') }}</small></td>
<td data-label="{{ __('portal.period') }}">{{ $period->starts_on->format('M d, Y') }} – {{ $period->ends_on->format('M d, Y') }}</td>
<td class="ap-num" data-label="{{ __('portal.amount') }}">₱{{ number_format($period->price_centavos / 100, 2) }}</td>
<td class="ap-ref" data-label="{{ __('billing.payment_reference') }}">{{ $period->payment_reference }}</td>
<td data-label="{{ __('portal.status') }}"><x-association.status :value="\App\Services\AssociationPortalService::periodState($period)"/></td>
</tr>@empty<tr><td colspan="5"><x-association.empty icon="subscription">{{ __('portal.no_periods') }}</x-association.empty></td></tr>@endforelse</tbody>
</table></div>
</section>
<div class="ap-pagination">{{ $items->links() }}</div>
@endsection
