@props(['items'])
<dl class="chart-stats">
    @foreach($items as $item)
        <div><dt><x-admin.icon :name="$item['icon']" size="16"/>{{ $item['label'] }}</dt><dd>{{ $item['value'] }}@isset($item['note'])<small>{{ $item['note'] }}</small>@endisset</dd></div>
    @endforeach
</dl>
