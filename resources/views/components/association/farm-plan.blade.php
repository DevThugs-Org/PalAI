@props(['farm', 'showPlots'=>true, 'width'=>640, 'height'=>380])
@php($shapes = collect([['boundary' => $farm->boundary, 'kind' => 'farm', 'label' => $farm->name]])->concat($showPlots ? $farm->plots->map(fn ($plot) => ['boundary' => $plot->boundary, 'kind' => 'plot', 'label' => $plot->name]) : []))
@php($map = app(\App\Services\AssociationMapService::class)->project($shapes, $width, $height, $showPlots ? 40 : 12))
@if($map)
<svg class="{{ $showPlots ? 'ap-plan' : 'ap-thumb' }}" viewBox="0 0 {{ $width }} {{ $height }}" role="img" aria-label="{{ __('portal.farm_boundary') }}: {{ $farm->name }}">
@if($showPlots)<x-association.map-ground :map="$map"/>@endif
@foreach($map['items'] as $item)<polygon class="ap-shape {{ $item['kind']==='farm' ? 'ap-shape-'.$farm->status->value : 'ap-shape-plot' }}" points="{{ $item['svg'] }}"><title>{{ $item['label'] }}</title></polygon>
@if($item['kind']==='plot')<text class="ap-plot-label" x="{{ $item['x'] }}" y="{{ $item['y'] }}">{{ $item['label'] }}</text>@endif
@endforeach
</svg>
@else
{{ $slot }}
@endif
