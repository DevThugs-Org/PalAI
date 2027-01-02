@props(['row'])
@php
    $display = \App\Services\Display::class;
    $share = $row['area'] > 0 ? min(100,round(100*$row['active']/$row['area'])) : 0;
@endphp
<article class="association town">
    <div class="association-body">
        <header>
            <span class="tile large tone-teal" aria-hidden="true"><x-admin.icon name="pin" size="24"/></span>
            <h3>{{ $row['municipality']!=='' ? $row['municipality'].', '.$row['province'] : __('common.unknown') }}</h3>
        </header>
        <dl class="tally four">
            <div><dt>{{ __('common.farmers') }}</dt><dd>{{ number_format($row['farmers']) }}</dd></div>
            <div><dt>{{ __('common.farms') }}</dt><dd>{{ number_format($row['farms']) }}</dd></div>
            <div><dt>{{ __('admin.area') }}</dt><dd>{{ $display::ha($row['area']) }}</dd></div>
            <div><dt>{{ __('admin.harvest_year') }}</dt><dd>{{ $display::kg($row['harvest']) }}</dd></div>
        </dl>
        <div>
            <p class="bar-label"><span class="icon-text"><x-admin.icon name="leaf" size="18"/>{{ __('admin.active_area') }}</span><strong>{{ $display::ha($row['active']) }}</strong></p>
            <div class="time-bar" aria-hidden="true"><i style="width:{{ $share }}%"></i></div>
        </div>
    </div>
</article>
