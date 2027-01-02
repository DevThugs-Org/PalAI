@props(['name','label','hint'=>'','type'=>'text','value'=>null,'options'=>[],'id'=>null,'also'=>[]])
@php
    $id ??= 'f-'.$name;
    $input = old($name,$value);
    if (!is_scalar($input)) $input = '';
    $message = collect([$name,...$also])->map(fn($key)=>$errors->first($key))->first(fn($text)=>filled($text));
    $describe = trim(($hint!==''?$id.'-help ':'').($message?$id.'-error':''));
    $attrs = $attributes->except('class')->merge(['id'=>$id,'name'=>$name,'aria-invalid'=>$message?'true':'false']);
    if ($describe) $attrs = $attrs->merge(['aria-describedby'=>$describe]);
    if (!in_array($type,['password','file']) && (string)$input !== (string)$value) $attrs = $attrs->merge(['data-saved'=>(string)$value]);
@endphp
<div {{ $attributes->only('class')->class('field') }}>
    <label for="{{ $id }}">{{ $label }} @if($attributes->get('required'))<small>{{ __('admin.required') }}</small>@endif</label>
    @if($type==='textarea')
        <textarea {{ $attrs }}>
{{ $input }}</textarea>
    @elseif($type==='select')
        <select {{ $attrs }}>@foreach($options as $key=>$text)<option value="{{ $key }}" @selected((string)$input===(string)$key)>{{ $text }}</option>@endforeach</select>
    @else
        <input type="{{ $type }}" {{ $attrs }} @unless(in_array($type,['password','file'])) value="{{ $input }}" @endunless>
    @endif
    @if($hint!=='')<p class="hint" id="{{ $id }}-help">{{ $hint }}</p>@endif
    @if($message)<p class="error" id="{{ $id }}-error">{{ $message }}</p>@endif
</div>
