@extends('layouts.association')
@section('content')
@php($dates = request()->only('from', 'to'))
<div class="ap-heading"><div><h1>{{ __('common.reports') }}</h1><p>{{ __('portal.report_intro') }}</p></div>
<div class="ap-actions ap-no-print"><button type="button" class="ap-button-secondary" data-ap-print hidden><x-association.icon name="print"/>{{ __('portal.print') }}</button><a class="ap-button ap-button-secondary" href="{{ route('association.reports.summary-export', $dates) }}"><x-association.icon name="download"/>{{ __('portal.summary_csv') }}</a><a class="ap-button" href="{{ route('association.reports.export', $dates) }}"><x-association.icon name="download"/>{{ __('portal.municipality_csv') }}</a></div></div>
<p class="ap-print-only">@if(\App\Services\AssociationPortalService::isPrototype($portalAssociation))<b>{{ __('portal.prototype') }}. {{ __('portal.synthetic') }}</b><br>@endif{{ $portalAssociation->name }} &middot; {{ request('from') || request('to') ? (request('from') ?: '…').' – '.(request('to') ?: today()->toDateString()) : __('portal.all_dates') }} &middot; {{ __('portal.printed', ['date' => today()->translatedFormat('F j, Y')]) }}</p>
<form method="get" class="ap-filters ap-panel">
<label>{{ __('portal.from') }}<input type="date" name="from" value="{{ request('from') }}"></label>
<label>{{ __('portal.to') }}<input type="date" name="to" value="{{ request('to') }}"></label><button>{{ __('portal.apply') }}</button>@if(array_filter($dates))<a class="ap-button ap-button-secondary" href="{{ route('association.reports.index') }}">{{ __('portal.reset') }}</a>@endif
<span class="ap-results">{{ __('portal.sharing_members') }}: {{ $summary['sharing_members'] }} / {{ $summary['active_members'] }}</span>
</form>
<div class="ap-kpis ap-kpis-4">
@foreach(['harvest_kg' => ['harvest', 'green'], 'revenue' => ['money', 'green'], 'cost' => ['records', 'amber'], 'net' => ['reports', 'clay']] as $key => [$icon, $tone])
<x-association.kpi :icon="$icon" :tone="$tone" :label="__('portal.'.$key)" :value="$key==='harvest_kg' ? number_format($summary[$key], 2) : ($summary[$key] < 0 ? '−' : '').'₱'.number_format(abs($summary[$key]), 2)" :unit="$key==='harvest_kg' ? 'kg' : null"/>
@endforeach
</div>
<div class="ap-two">
<section class="ap-panel"><h2>{{ __('portal.recorded_production') }}</h2>@if(collect($monthly)->sum('kg') > 0)<x-association.columns :months="$monthly" :series="['kg' => __('portal.harvest_kg')]" :caption="__('portal.monthly_harvest')"/>@else<x-association.empty icon="harvest">{{ __('portal.no_harvests') }}</x-association.empty>@endif</section>
<section class="ap-panel"><h2>{{ __('portal.by_variety') }}</h2>@if($breakdown['varieties']->isNotEmpty())<x-association.rows :items="$breakdown['varieties']->map(fn ($row) => ['label' => $row->label, 'value' => (float) $row->total, 'display' => number_format($row->total).' kg'])"/>@else<x-association.empty icon="harvest">{{ __('portal.no_harvests') }}</x-association.empty>@endif</section>
</div>
<div class="ap-two">
<section class="ap-panel"><h2>{{ __('portal.value_cost') }}</h2>@if(collect($monthly)->sum(fn ($row) => $row['value'] + $row['cost']) > 0)<x-association.columns :months="$monthly" unit="php" :series="['value' => __('portal.revenue'), 'cost' => __('portal.cost')]" :caption="__('portal.monthly_finance')"/>@else<x-association.empty icon="money">{{ __('portal.no_finance') }}</x-association.empty>@endif</section>
<section class="ap-panel"><h2>{{ __('portal.by_category') }}</h2>@if($breakdown['expenses']->isNotEmpty())<x-association.rows tone="cost" :items="$breakdown['expenses']->map(fn ($row) => ['label' => __('farming.'.$row->label), 'value' => (int) $row->total, 'display' => '₱'.number_format($row->total / 100, 2)])"/>@else<x-association.empty icon="money">{{ __('portal.no_finance') }}</x-association.empty>@endif</section>
</div>
<section class="ap-panel">
<div class="ap-section-title"><h2>{{ __('portal.latest_harvests') }}</h2><a class="ap-link ap-no-print" href="{{ route('association.records.index', ['season_status' => 'harvested']) }}">{{ __('common.records') }}<x-association.icon name="arrow"/></a></div>
@if($harvests->isNotEmpty())<div class="ap-table-wrap"><table class="ap-cards">
<thead><tr><th>{{ __('portal.farm') }}</th><th>{{ __('portal.harvested_on') }}</th><th>{{ __('portal.variety') }}</th><th class="ap-num">{{ __('portal.harvest_kg') }}</th><th class="ap-num">{{ __('portal.price_kg') }}</th><th class="ap-num">{{ __('portal.revenue') }}</th></tr></thead>
<tbody>@foreach($harvests as $harvest)@php($plot = $harvest->cropSeason->farmPlot)<tr><td><span><a href="{{ route('association.farms.show', $plot->farm) }}">{{ $plot->farm->name }}</a><small>{{ $plot->farm->user->name }} &middot; {{ $plot->name }}</small></span></td>
<td data-label="{{ __('portal.harvested_on') }}">{{ $harvest->harvested_on->translatedFormat('M d, Y') }}</td><td data-label="{{ __('portal.variety') }}">{{ $harvest->cropSeason->variety }}</td>
<td class="ap-num" data-label="{{ __('portal.harvest_kg') }}">{{ number_format($harvest->quantity_kg) }} kg</td><td class="ap-num" data-label="{{ __('portal.price_kg') }}">₱{{ number_format($harvest->price_per_kg_centavos / 100, 2) }}</td><td class="ap-num" data-label="{{ __('portal.revenue') }}">₱{{ number_format($harvest->quantity_kg * $harvest->price_per_kg_centavos / 100, 2) }}</td></tr>@endforeach</tbody></table></div>
<p class="ap-caption">{{ __('portal.latest_harvests_note') }}</p>
@else<x-association.empty icon="harvest">{{ __('portal.no_harvests') }}</x-association.empty>@endif
</section>
@if($reportMap['farms']->isNotEmpty())<section class="ap-panel ap-no-print">
<h2>{{ __('portal.report_map') }}</h2>
<x-association.geo-map :features="$reportMap['features']" :simulated="\App\Services\AssociationPortalService::isPrototype($portalAssociation)"><x-association.farm-map :farms="$reportMap['farms']" :height="330"/></x-association.geo-map>
</section>@endif
<section class="ap-panel">
<h2>{{ __('portal.by_municipality') }}</h2>
<div class="ap-table-wrap"><table>
<thead><tr><th>{{ __('common.municipality') }}</th><th class="ap-num">{{ __('portal.sharing_farms') }}</th><th class="ap-num">{{ __('portal.cost') }}</th><th class="ap-num">{{ __('portal.harvest_kg') }}</th></tr></thead>
<tbody>@forelse($rows as $row)<tr><td>{{ $row['municipality'] }}</td><td class="ap-num">{{ $row['farms'] }}</td><td class="ap-num"><data value="{{ $row['amount_centavos'] }}">₱{{ number_format($row['amount_centavos'] / 100, 2) }}</data></td><td class="ap-num">{{ number_format($row['quantity_kg'], 2) }} kg</td></tr>@empty<tr><td colspan="4"><x-association.empty icon="lock">{{ __('portal.no_shared_records') }}</x-association.empty></td></tr>@endforelse</tbody>
</table></div>
<p class="ap-caption">{{ __('portal.csv_note') }}</p>
</section>
<details class="ap-notice"><summary>{{ __('portal.about_figures') }}</summary><p>{{ __('portal.report_scope') }}</p><p>{{ __('portal.report_dates') }}</p><p>{{ __('portal.export_entitlement') }}</p></details>
@endsection
