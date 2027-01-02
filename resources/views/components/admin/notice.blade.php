@props(['tone'=>'info'])
@php
    $icon = ['success'=>'check','warning'=>'alert','danger'=>'alert','info'=>'info'][$tone];
    $class = $tone === 'danger' ? 'danger-tone' : $tone;
@endphp
<div {{ $attributes->class(['notice',$class]) }}><x-admin.icon :name="$icon"/><div>{{ $slot }}</div></div>
