@props(['items'])
<dl {{ $attributes->class('facts') }}>
    @foreach($items as $label=>$value)<div><dt>{{ $label }}</dt><dd>{{ filled($value) ? $value : '—' }}</dd></div>@endforeach
    {{ $slot }}
</dl>
