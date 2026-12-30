@props(['statuses'])
@php($total = array_sum($statuses))
<div class="ap-split" role="img" aria-label="{{ collect($statuses)->map(fn ($count, $status) => __('farming.'.$status).': '.$count)->implode(', ') }}">
@if($total)@foreach($statuses as $status => $count)@if($count)<span class="ap-fill-{{ $status }}" style="flex-grow:{{ $count }}" title="{{ __('farming.'.$status) }}: {{ $count }}"></span>@endif @endforeach @endif
</div>
<ul class="ap-legend ap-legend-counts">@foreach($statuses as $status => $count)<li><a href="{{ route('association.farms.index', ['status' => $status]) }}"><i class="ap-fill-{{ $status }}"></i>{{ __('farming.'.$status) }}<b>{{ $count }}</b></a></li>@endforeach</ul>
