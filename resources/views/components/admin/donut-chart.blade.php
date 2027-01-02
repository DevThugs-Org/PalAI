@props(['title','items','empty','unit','icon'=>null])
@php
    // Each item has a label, value, icon and fixed tone. Slices keep the given order.
    $items = collect($items)->where('value','>',0)->values();
    $total = $items->sum('value');
    $gap = $items->count() > 1 ? 0.7 : 0;
    $start = 0;
    $share = fn($value) => round(100*$value/$total).'%';
@endphp
<x-admin.card :title="$title" class="chart" :icon="$icon">
    @if($total>0)
        <div class="donut" aria-hidden="true">
            <svg viewBox="0 0 160 160">
                @foreach($items as $item)
                    @php($size = 100*$item['value']/$total)
                    <circle class="tone-{{ $item['tone'] }}" cx="80" cy="80" r="64" pathLength="100" stroke-dasharray="{{ round(max($size-$gap,0.4),3) }} 100" stroke-dashoffset="{{ round(-$start-$gap/2,3) }}"><title>{{ $item['label'] }}: {{ number_format($item['value']) }} ({{ $share($item['value']) }})</title></circle>
                    @php($start += $size)
                @endforeach
            </svg>
            <p><strong>{{ number_format($total) }}</strong><span>{{ $unit }}</span></p>
        </div>
        <ul class="legend">
            @foreach($items as $item)
                <li><span class="tile tone-{{ $item['tone'] }}" aria-hidden="true"><x-admin.icon :name="$item['icon']" size="18"/></span>{{ $item['label'] }}<b>{{ number_format($item['value']) }}</b><span class="muted">{{ $share($item['value']) }}</span></li>
            @endforeach
        </ul>
        <details>
            <summary>{{ __('admin.table') }}</summary>
            @php($columns = [__('admin.category'),['label'=>__('admin.value'),'numeric'=>true],['label'=>__('admin.share'),'numeric'=>true]])
            <x-admin.table :caption="$title" :columns="$columns">
                @foreach($items as $item)<tr><x-admin.cell header :column="$columns[0]">{{ $item['label'] }}</x-admin.cell><x-admin.cell :column="$columns[1]">{{ number_format($item['value']) }}</x-admin.cell><x-admin.cell :column="$columns[2]">{{ $share($item['value']) }}</x-admin.cell></tr>@endforeach
            </x-admin.table>
        </details>
    @else
        <p class="muted">{{ $empty }}</p>
    @endif
</x-admin.card>
