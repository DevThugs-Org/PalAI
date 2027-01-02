@props(['values'=>[],'chips'=>[],'keep'=>[],'inline'=>false,'floating'=>false])
@php
    $url = function (array $drop) use ($values) {
        $query = array_filter(array_diff_key($values, array_flip($drop)), 'filled');
        return url()->current().($query ? '?'.http_build_query($query) : '');
    };
    $linked = ['province'=>['province','municipality'],'dates'=>['from','to']];
    $chips = array_filter($chips, 'filled');
@endphp
<form method="get" action="{{ url()->current() }}" {{ $attributes->class(['card filters','filters-inline'=>$inline || $floating,'floating'=>$floating]) }}>
    @foreach($keep as $name=>$value)@if(filled($value))<input type="hidden" name="{{ $name }}" value="{{ $value }}">@endif @endforeach
    {{ $slot }}
    <div class="filter-actions">
        <x-admin.button variant="primary" icon="search">{{ __('admin.apply') }}</x-admin.button>
        @isset($side)<div class="filter-side">{{ $side }}</div>@endisset
        @if($chips)
            <div class="chips">
                <span class="muted">{{ __('admin.showing') }}</span>
                @foreach($chips as $name=>$text)
                    <a class="chip" href="{{ $url($linked[$name] ?? [$name]) }}"><span class="sr-only">{{ __('admin.remove_filter') }}</span>{{ $text }}<x-admin.icon name="close" size="16"/></a>
                @endforeach
                <a href="{{ url()->current().(array_filter($keep,'filled') ? '?'.http_build_query(array_filter($keep,'filled')) : '') }}">{{ __('admin.clear') }}</a>
            </div>
        @endif
    </div>
</form>
