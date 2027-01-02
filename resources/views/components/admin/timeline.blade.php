@props(['events'])
<ol class="timeline">
    @foreach($events as $event)
        <li>
            <x-admin.badge :status="$event->context['state'] ?? 'unknown'"/>
            <span>{{ $event->name ?? '—' }}</span>
            <time datetime="{{ $event->created_at->toIso8601String() }}">{{ $event->created_at->format('d M Y, H:i') }}</time>
        </li>
    @endforeach
</ol>
