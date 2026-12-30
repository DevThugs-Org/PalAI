@props(['subscription', 'link'=>true])
@php($period = $subscription['period'])
<div class="ap-sub ap-sub-{{ $subscription['state'] }}">
<div class="ap-sub-top"><span class="ap-chip"><x-association.icon name="subscription"/></span><x-association.status :value="$subscription['state']"/></div>
<strong>{{ $period?->plan ?? __('portal.no_subscription') }}</strong>
@if($period)<p>{{ $period->starts_on->format('M d, Y') }} – {{ $period->ends_on->format('M d, Y') }}</p>@endif
@if($subscription['state'] === 'active')@php($length = max(1, $period->starts_on->diffInDays($period->ends_on)))<div class="ap-window" role="img" aria-label="{{ __('portal.sub_active', ['days' => $subscription['days']]) }}"><i style="width:{{ round(($length - $subscription['days']) / $length * 100) }}%"></i></div>@endif
<p>{{ __('portal.sub_'.$subscription['state'], ['days' => $subscription['days']]) }}</p>
@if($link)<a class="ap-link" href="{{ route('association.subscription.index') }}">{{ __('portal.manage_subscription') }}<x-association.icon name="arrow"/></a>@endif
</div>
