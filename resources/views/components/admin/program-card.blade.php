@props(['program','today','url'])
@php
    $phase = $program->opens_on->gt($today) ? 'upcoming' : ($program->closes_on->lt($today) ? 'closed' : 'open');
    $queue = fn($status) => route('admin.applications.index',['program'=>$program->id,'status'=>$status]);
    $needs = ($program->count_submitted ?? 0) + ($program->count_under_review ?? 0);
    $counts = [
        ['needs_action',__('admin.needs'),$needs], ['approved',__('assistance.approved'),$program->count_approved ?? 0],
        ['rejected',__('assistance.rejected'),$program->count_rejected ?? 0],
    ];
    // Opening and closing days both count as open.
    $days = $program->opens_on->diffInDays($program->closes_on) + 1;
    $used = min(100,max(0,round(100*($program->opens_on->diffInDays($today) + 1)/$days)));
@endphp
<article class="association program">
    <div class="association-body">
        <header>
            <span class="tile large tone-{{ ['open'=>'green','upcoming'=>'blue','closed'=>'slate'][$phase] }}" aria-hidden="true"><x-admin.icon name="assistance" size="24"/></span>
            <h2><a href="{{ $url }}">{{ $program->name }}</a></h2>
            <x-admin.badge group="admin.program" :status="$phase"/>
        </header>
        <p class="clamp">{{ $program->description }}</p>
        <ul class="details">
            <li><x-admin.icon name="calendar" size="18"/><span><span class="sr-only">{{ __('admin.open_dates') }}: </span>{{ $program->opens_on->format('d M Y') }} – {{ $program->closes_on->format('d M Y') }}</span></li>
            <li><x-admin.icon name="clock" size="18"/><span>{{ \App\Services\Display::programTiming($program->opens_on,$program->closes_on,$today) }}</span></li>
        </ul>
        @if($phase==='open')<div class="time-bar" aria-hidden="true"><i style="width:{{ $used }}%"></i></div>@endif
        <ul class="tally">
            @foreach($counts as [$status,$label,$count])
                <li>
                    @if($count>0)
                        <a @class(['needs'=>$status==='needs_action']) href="{{ $queue($status) }}" aria-label="{{ $count.' '.$label.' · '.$program->name }}">{{ $count }}</a>
                    @else
                        <span class="muted">0</span>
                    @endif
                    <small>{{ $label }}</small>
                </li>
            @endforeach
        </ul>
        <div class="actions">
            @if($needs>0)<x-admin.button size="sm" variant="solid" icon="eye" :href="$queue('needs_action')" :aria-label="__('admin.review_case').' '.$needs.' · '.$program->name">{{ __('admin.review_case') }} {{ $needs }}</x-admin.button>@endif
            <x-admin.button size="sm" icon="edit" :href="$url" :aria-label="__('admin.edit').' '.$program->name">{{ __('admin.edit') }}</x-admin.button>
        </div>
    </div>
</article>
