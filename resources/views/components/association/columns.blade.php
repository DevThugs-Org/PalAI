@props(['months', 'series', 'unit'=>'kg', 'caption'])
@php
    $peak = collect($months)->flatMap(fn ($row) => array_map(fn ($key) => $row[$key], array_keys($series)))->max() ?: 0;
    $power = $peak > 0 ? 10 ** floor(log10($peak)) : 1;
    $top = collect([1, 2, 4, 5, 10])->map(fn ($step) => $step * $power)->first(fn ($value) => $value >= $peak);
    $format = fn ($value) => $unit === 'kg' ? number_format($value).' kg' : '₱'.number_format($value, 2);
    $tick = fn ($value) => ($unit === 'kg' ? '' : '₱').($top >= 1000000 ? rtrim(rtrim(number_format($value / 1000000, 2), '0'), '.').($value ? 'M' : '') : ($top >= 10000 ? rtrim(rtrim(number_format($value / 1000, 1), '0'), '.').($value ? 'K' : '') : number_format($value, $top < 4 ? 1 : 0)));
@endphp
<figure class="ap-chart">
<div class="ap-chart-head"><figcaption>{{ $caption }}</figcaption>@if(count($series) > 1)<ul class="ap-legend">@foreach($series as $key => $label)<li><i class="ap-series-{{ $key }}"></i>{{ $label }}</li>@endforeach</ul>@endif</div>
<div class="ap-plot">
<div class="ap-axis" aria-hidden="true">@foreach([1, .75, .5, .25, 0] as $part)<span style="bottom:{{ $part * 100 }}%">{{ $tick($top * $part) }}</span>@endforeach</div>
<div class="ap-columns">
@foreach($months as $row)
<div class="ap-column" tabindex="0" role="img" aria-label="{{ $row['month']->translatedFormat('F Y') }}: {{ collect($series)->map(fn ($label, $key) => $label.' '.$format($row[$key]))->implode(', ') }}">
<div class="ap-bars">@foreach($series as $key => $label)<span class="ap-series-{{ $key }}" style="height:{{ round($row[$key] / $top * 100, 2) }}%">@if(count($series) === 1 && $peak > 0 && $row[$key] == $peak)<b>{{ number_format($peak) }}</b>@endif</span>@endforeach</div>
<small>{{ $row['month']->translatedFormat('M') }}@if($loop->first || $row['month']->month === 1)<br>{{ $row['month']->format('Y') }}@endif</small>
<div class="ap-tip" aria-hidden="true"><strong>{{ $row['month']->translatedFormat('F Y') }}</strong>@foreach($series as $key => $label)<span><i class="ap-series-{{ $key }}"></i>{{ $label }} <b>{{ $format($row[$key]) }}</b></span>@endforeach</div>
</div>
@endforeach
</div></div>
<details class="ap-data"><summary>{{ __('portal.view_table') }}</summary><div class="ap-table-wrap"><table><thead><tr><th>{{ __('portal.month') }}</th>@foreach($series as $label)<th class="ap-num">{{ $label }}</th>@endforeach</tr></thead><tbody>@foreach($months as $row)<tr><td>{{ $row['month']->translatedFormat('M Y') }}</td>@foreach($series as $key => $label)<td class="ap-num">{{ $format($row[$key]) }}</td>@endforeach</tr>@endforeach</tbody></table></div></details>
</figure>
