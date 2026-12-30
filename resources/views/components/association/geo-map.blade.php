@props(['features', 'size'=>'md', 'linked'=>true, 'simulated'=>false])
{{-- The slot is the locally drawn boundary view: used without JavaScript, without tiles or offline. --}}
@php
    $service = app(\App\Services\AssociationMapService::class);
    $layers = $service->layers();
    $counts = collect($features)->pluck('properties')->where('kind', 'farm')->countBy('status');
    $payload = [
        'layers' => (object) $layers, 'initial' => $service->defaultLayer(), 'features' => $features, 'linked' => $linked,
        'labels' => collect(['declared' => 'declared_short', 'computed' => 'computed_short', 'plots' => 'map_plots', 'season' => 'map_season', 'estimate' => 'estimated_harvest', 'harvest' => 'harvest_kg', 'details' => 'open_farm', 'review' => 'review_farm', 'street' => 'map_street', 'satellite' => 'map_satellite', 'hybrid' => 'map_hybrid', 'offline' => 'map_offline', 'failed' => 'map_layer_failed', 'refused' => 'map_layer_refused', 'partial' => 'map_partial', 'full' => 'map_full', 'exitFull' => 'map_exit_full', 'noMatch' => 'map_no_match'])->map(fn ($key) => __('portal.'.$key)),
    ];
@endphp
@if($features)
@once
@push('scripts')
@vite('resources/js/association-map.js')
@endpush
@endonce
<div class="ap-geo ap-geo-{{ $size }}" data-ap-geo>
<script type="application/json" data-ap-geo-data>{!! json_encode($payload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) !!}</script>
<div class="ap-geo-bar" data-ap-geo-bar hidden>
@if(count($layers) > 1)<div class="ap-seg" role="group" aria-label="{{ __('portal.map_layer') }}">@foreach($layers as $name => $layer)<button type="button" data-ap-layer="{{ $name }}" aria-pressed="false">{{ __('portal.map_'.$name) }}</button>@endforeach</div>@endif
@if($counts->sum() > 1)
<div class="ap-geo-search"><input type="search" data-ap-geo-search autocomplete="off" aria-label="{{ __('portal.map_search') }}" placeholder="{{ __('portal.map_search') }}"><div class="ap-geo-results" data-ap-geo-results hidden></div></div>
<fieldset class="ap-geo-filter"><legend>{{ __('portal.verification') }}</legend>@foreach(['verified', 'submitted', 'returned', 'draft'] as $status)@if($counts[$status] ?? 0)<label><input type="checkbox" data-ap-status="{{ $status }}" autocomplete="off" checked><i class="ap-fill-{{ $status }}"></i>{{ __('farming.'.$status) }} <b>{{ $counts[$status] }}</b></label>@endif @endforeach</fieldset>
@endif
<label class="ap-geo-toggle"><input type="checkbox" data-ap-geo-outlines autocomplete="off" checked>{{ __('portal.map_outlines') }}</label>
<div class="ap-geo-tools"><button type="button" class="ap-button-secondary" data-ap-geo-fit><x-association.icon name="area"/>{{ __('portal.map_fit') }}</button><button type="button" class="ap-button-secondary" data-ap-geo-full aria-pressed="false"><x-association.icon name="expand"/><span>{{ __('portal.map_full') }}</span></button></div>
</div>
<div class="ap-geo-status" data-ap-geo-status role="status" hidden><span></span><button type="button" class="ap-button-secondary" data-ap-geo-retry hidden>{{ __('portal.map_retry') }}</button></div>
<div class="ap-geo-stage"><div class="ap-geo-canvas" data-ap-geo-canvas role="region" aria-label="{{ __('portal.farm_map') }}" hidden></div><div class="ap-geo-loading" data-ap-geo-loading hidden>{{ __('portal.map_loading') }}</div></div>
<div data-ap-geo-fallback>{{ $slot }}</div>
</div>
@if($simulated && isset($portalAssociation) && str_starts_with((string) $portalAssociation->contact, \App\Services\AssociationPortalService::PROTOTYPE_MARK))
<p class="ap-caption"><b>{{ __('portal.map_simulated_short') }}</b> {{ __('portal.map_simulated') }} <a href="https://source.coop/ftw/global-data/predictions/vectors" target="_blank" rel="noopener">Fields of The World</a> (<a href="https://creativecommons.org/licenses/by/4.0/" target="_blank" rel="noopener">CC BY 4.0</a>).</p>
@elseif($simulated)
<p class="ap-caption"><b>{{ __('portal.map_simulated_short') }}</b> {{ __('portal.map_synthetic_note') }}</p>
@else
<p class="ap-caption">{{ __('portal.map_geo_note') }}</p>
@endif
@else
{{ $slot }}
@endif
