@props(['title','values','empty','variant'=>'bars','unit'=>null,'total'=>null,'pending'=>[],'icon'=>null,'stats'=>[],'highlight'=>false,'tone'=>null])
@php
    $peak = collect($values)->max();
    $format = fn($value) => rtrim(rtrim(number_format($value,4),'0'),'.');
@endphp
<x-admin.card :title="$title" class="chart" :icon="$icon">
    @if($total !== null && $peak>0)
        <x-slot:actions><strong class="chart-total">{{ $total }}</strong></x-slot:actions>
    @endif
    @if($stats && $peak>0)<x-admin.chart-stats :items="$stats"/>@endif
    @if($peak>0)
        @if($variant==='columns')
            <div class="columns-scroll" tabindex="0" role="group" aria-label="{{ $title }}">
                <div class="columns" aria-hidden="true">
                    @foreach($values as $key=>$value)
                        <div @class(['best'=>$highlight && $value==$peak]) title="{{ $key }}: {{ $format($value) }}"><b>{{ $value>=1000000 ? number_format($value/1000000,2).'M' : ($value>0 ? number_format($value) : '') }}</b><span><i style="height:{{ 100*$value/$peak }}%"></i></span><em>{{ $key }}</em></div>
                    @endforeach
                    @foreach($pending as $key)
                        <div class="pending"><b></b><span></span><em>{{ $key }}</em></div>
                    @endforeach
                </div>
            </div>
        @else
            <div class="bars {{ $tone ? 'tone-'.$tone : '' }}" aria-hidden="true">
                @foreach($values as $key=>$value)
                    <div class="bar">{{ $key }} <span>@if($value>0)<i style="width:{{ 100*$value/$peak }}%"></i>@endif</span> {{ $format($value) }}</div>
                @endforeach
            </div>
        @endif
        <details>
            <summary>{{ __('admin.table') }}</summary>
            @php($columns = [__('admin.category'),['label'=>$unit ?? __('admin.value'),'numeric'=>true]])
            <x-admin.table :caption="$title" :columns="$columns">
                @foreach($values as $key=>$value)<tr><x-admin.cell header :column="$columns[0]">{{ $key }}</x-admin.cell><x-admin.cell :column="$columns[1]">{{ $format($value) }}</x-admin.cell></tr>@endforeach
            </x-admin.table>
        </details>
    @else
        <p class="muted">{{ $empty }}</p>
    @endif
</x-admin.card>
