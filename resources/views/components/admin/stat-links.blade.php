@props(['label','items'])
{{-- Each item links to a filtered list and shows how many records that list holds. --}}
<nav @class(['stat-links','six'=>count($items)>4]) aria-label="{{ $label }}">
    @foreach($items as $item)
        <a href="{{ $item['href'] }}" @if($item['current']) aria-current="true" @endif>
            <span class="tile tone-{{ $item['tone'] }}" aria-hidden="true"><x-admin.icon :name="$item['icon']"/></span>
            <span>{{ $item['label'] }}<strong>{{ number_format($item['count']) }}</strong></span>
        </a>
    @endforeach
</nav>
