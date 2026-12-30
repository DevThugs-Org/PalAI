@props(['season'])
@php($cost = $season->expenses->sum('amount_centavos'))
@php($value = $season->harvests->sum(fn ($h) => $h->quantity_kg * $h->price_per_kg_centavos))
@php($peso = fn ($centavos) => ($centavos < 0 ? '−' : '').'₱'.number_format(abs($centavos) / 100, 2))
<dl class="ap-season-sum">
@if($season->harvests->isNotEmpty())<div><dt>{{ __('portal.harvest_kg') }}</dt><dd>{{ number_format($season->harvests->sum('quantity_kg')) }} kg</dd></div>
<div><dt>{{ __('portal.revenue') }}</dt><dd>{{ $peso($value) }}</dd></div>
@endif
<div><dt>{{ __('portal.cost') }}</dt><dd>{{ $peso($cost) }}</dd></div>
@if($season->harvests->isNotEmpty())<div><dt>{{ __('portal.net') }}</dt><dd>{{ $peso($value - $cost) }}</dd></div>
@elseif($season->status->value === 'active')<div><dt>{{ __('portal.estimated_harvest') }}</dt><dd>{{ \App\Services\AssociationPortalService::estimatedHarvest($season)->translatedFormat('M d, Y') }}</dd></div>@endif
</dl>
<div class="ap-ledger">
<div class="ap-ledger-work"><h3><x-association.icon name="activity"/>{{ __('common.activities') }} ({{ $season->activities->count() }})</h3><ul>@foreach($season->activities->sortBy('performed_at') as $activity)<li><time>{{ $activity->performed_at->translatedFormat('M d, Y') }}</time><span><b>{{ __('farming.'.$activity->type->value) }}</b> &middot; {{ __('farming.'.$activity->growth_stage?->value) }}@if($activity->notes)<small>{{ $activity->notes }}</small>@endif @foreach($activity->inputs as $input)<small>{{ $input->name }}: {{ (float) $input->quantity }} {{ $input->unit }}</small>@endforeach</span></li>@endforeach</ul></div>
<div class="ap-ledger-cost"><h3><x-association.icon name="money"/>{{ __('common.expenses') }} ({{ $season->expenses->count() }})</h3><ul>@foreach($season->expenses->sortBy('spent_on') as $expense)<li><time>{{ $expense->spent_on->translatedFormat('M d, Y') }}</time><span><b>{{ __('farming.'.$expense->category->value) }}</b>@if($expense->description)<small>{{ $expense->description }}</small>@endif</span><strong>{{ $peso($expense->amount_centavos) }}</strong></li>@endforeach</ul></div>
<div class="ap-ledger-harvest"><h3><x-association.icon name="harvest"/>{{ __('common.harvests') }} ({{ $season->harvests->count() }})</h3><ul>@foreach($season->harvests as $harvest)<li><time>{{ $harvest->harvested_on->translatedFormat('M d, Y') }}</time><span><b>{{ number_format($harvest->quantity_kg) }} kg</b><small>{{ $peso($harvest->price_per_kg_centavos) }} / kg</small></span><strong>{{ $peso($harvest->quantity_kg * $harvest->price_per_kg_centavos) }}</strong></li>@endforeach</ul>@if($season->harvests->isEmpty())<p class="ap-muted">{{ __('portal.no_harvest_yet') }}</p>@endif</div>
</div>
