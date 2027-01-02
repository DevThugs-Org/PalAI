@props(['label','value','note'=>'','href'=>null,'icon'=>null,'text'=>false,'tone'=>null])
<div @class(['metric','with-icon'=>$icon])>
    @if($icon)<span class="metric-icon {{ $tone ? 'tone-'.$tone : '' }}" aria-hidden="true"><x-admin.icon :name="$icon"/></span>@endif
    <p class="metric-label">@if($href)<a href="{{ $href }}">{{ $label }}</a>@else<span>{{ $label }}</span>@endif</p>
    <strong @class(['zero'=>(string)$value==='0','text'=>$text])>{{ $value }}</strong>
    <div>@if($note!=='')<p>{{ $note }}</p>@endif{{ $slot }}</div>
</div>
