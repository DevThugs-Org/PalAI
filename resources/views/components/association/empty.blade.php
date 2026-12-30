@props(['icon'=>'records', 'href'=>null, 'action'=>null])
<div {{ $attributes->class('ap-empty') }}><x-association.icon :name="$icon"/><p>{{ $slot }}</p>@if($href)<a class="ap-button ap-button-secondary" href="{{ $href }}">{{ $action }}</a>@endif</div>
