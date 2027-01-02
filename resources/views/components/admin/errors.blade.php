@props(['content'=>''])
@php($aliases = ['verified_centavos'=>'verified_pesos'])
<x-admin.notice tone="danger" id="errors" role="alert" tabindex="-1">
    <strong>{{ __('admin.check') }}</strong>
    <ul>
        @foreach($errors->getMessages() as $key=>$messages)
            @php($target = 'f-'.($aliases[$key] ?? $key))
            @foreach($messages as $message)
                <li>@if(str_contains($content,'id="'.e($target).'"'))<a class="danger" href="#{{ $target }}">{{ $message }}</a>@else{{ $message }}@endif</li>
            @endforeach
        @endforeach
    </ul>
</x-admin.notice>
