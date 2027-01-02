@props(['variant'=>'clear','size'=>'md','href'=>null,'icon'=>null])
@php($attributes = $attributes->class(['glass','glass--'.$variant=>$variant!=='clear','glass--sm'=>$size==='sm']))
@if($href !== null)
<a href="{{ $href }}" {{ $attributes }}>@if($icon)<x-admin.icon :name="$icon" size="16"/>@endif{{ $slot }}</a>
@else
<button {{ $attributes->merge(['type'=>'submit']) }}>@if($icon)<x-admin.icon :name="$icon" size="16"/>@endif{{ $slot }}</button>
@endif
