@props(['value'])
@if($value>0)<span class="count">@if($value>99)<span aria-hidden="true">99+</span><span class="sr-only">{{ number_format($value) }}</span>@else{{ $value }}@endif<span class="sr-only"> {{ $slot }}</span></span>@endif
